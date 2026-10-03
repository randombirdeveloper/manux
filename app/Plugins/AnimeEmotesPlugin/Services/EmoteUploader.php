<?php

declare(strict_types=1);

namespace App\Plugins\AnimeEmotesPlugin\Services;

use App\Core\Path;
use RuntimeException;

final class EmoteUploader
{
    private string $uploadBaseDir;
    private int $maxBytes;
    private array $allowedMimes = [
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
    ];

    public function __construct(?string $uploadBaseDir = null, int $maxBytes = 2097152)
    {
        $this->uploadBaseDir = $uploadBaseDir ?? Path::public('uploads/emotes');
        $this->maxBytes = $maxBytes;
    }

    public function upload(array $file, string $tenantId = 'default'): array
    {
        if (empty($file['tmp_name']) || !is_uploaded_file((string)$file['tmp_name'])) {
            throw new RuntimeException('anime_emotes.file_upload_error');
        }

        if ((int)($file['size'] ?? 0) > $this->maxBytes) {
            throw new RuntimeException('anime_emotes.file_too_large');
        }

        $tmpPath = (string)$file['tmp_name'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? (string)finfo_file($finfo, $tmpPath) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        if (!isset($this->allowedMimes[$mime])) {
            throw new RuntimeException('anime_emotes.invalid_mime_type');
        }

        $extension = $this->allowedMimes[$mime];
        $safeTenant = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $tenantId);
        $targetDir = $this->uploadBaseDir . '/' . $safeTenant;

        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0775, true);
        }

        $filename = 'emote_' . bin2hex(random_bytes(8)) . '.' . $extension;
        $destPath = $targetDir . '/' . $filename;

        if (!move_uploaded_file($tmpPath, $destPath)) {
            throw new RuntimeException('anime_emotes.file_move_error');
        }

        $relativeUrl = '/uploads/emotes/' . $safeTenant . '/' . $filename;
        $isAnimated = $this->checkIfAnimated($destPath, $mime);
        $dimensions = @getimagesize($destPath);
        $width = is_array($dimensions) ? (int)$dimensions[0] : 32;
        $height = is_array($dimensions) ? (int)$dimensions[1] : 32;

        $thumbnailUrl = null;
        if ($isAnimated && function_exists('imagecreatefromstring')) {
            $thumbFilename = 'thumb_' . pathinfo($filename, PATHINFO_FILENAME) . '.webp';
            $thumbDest = $targetDir . '/' . $thumbFilename;
            if ($this->createThumbnail($destPath, $thumbDest, 64, 64)) {
                $thumbnailUrl = '/uploads/emotes/' . $safeTenant . '/' . $thumbFilename;
            }
        }

        return [
            'url' => $relativeUrl,
            'thumbnail_url' => $thumbnailUrl ?? $relativeUrl,
            'width' => $width,
            'height' => $height,
            'is_animated' => $isAnimated,
        ];
    }

    private function checkIfAnimated(string $filePath, string $mime): bool
    {
        if ($mime === 'image/gif') {
            $contents = (string)@file_get_contents($filePath);
            return preg_match_all('#\x00\x21\xF9\x04.{4}\x00(\x2C|\x21)#s', $contents) > 1;
        }

        if ($mime === 'image/webp') {
            $contents = (string)@file_get_contents($filePath);
            return str_contains($contents, 'ANIM');
        }

        return false;
    }

    private function createThumbnail(string $src, string $dst, int $maxWidth, int $maxHeight): bool
    {
        $raw = @file_get_contents($src);
        if ($raw === false) {
            return false;
        }

        $image = @imagecreatefromstring($raw);
        if ($image === false) {
            return false;
        }

        $origW = imagesx($image);
        $origH = imagesy($image);

        $ratio = min($maxWidth / max(1, $origW), $maxHeight / max(1, $origH));
        $targetW = max(1, (int)round($origW * $ratio));
        $targetH = max(1, (int)round($origH * $ratio));

        $thumb = imagecreatetruecolor($targetW, $targetH);
        imagealphablending($thumb, false);
        imagesavealpha($thumb, true);
        $transparent = imagecolorallocatealpha($thumb, 255, 255, 255, 127);
        if ($transparent !== false) {
            imagefilledrectangle($thumb, 0, 0, $targetW, $targetH, $transparent);
        }

        imagecopyresampled($thumb, $image, 0, 0, 0, 0, $targetW, $targetH, $origW, $origH);

        $success = function_exists('imagewebp') ? @imagewebp($thumb, $dst, 85) : false;

        imagedestroy($thumb);
        imagedestroy($image);

        return $success;
    }
}
