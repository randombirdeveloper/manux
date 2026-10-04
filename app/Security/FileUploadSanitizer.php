<?php

declare(strict_types=1);

namespace App\Security;

use InvalidArgumentException;

class FileUploadSanitizer
{
    public static function inspectBinaryContent(string $content, string $extension): void
    {
        if ($content === '' || preg_match('/<\?(?:php|=)/i', $content) === 1 || preg_match('/<script\s+language\s*=\s*["\']?php/i', $content) === 1) {
            throw new InvalidArgumentException(__('errors.invalid_upload_content'));
        }

        $ext = strtolower($extension);
        $mimeTypes = [
            'png' => ['image/png'],
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'gif' => ['image/gif'],
            'webp' => ['image/webp'],
            'avif' => ['image/avif', 'image/heif'],
            'svg' => ['image/svg+xml', 'image/svg', 'text/xml', 'text/plain'],
            'pdf' => ['application/pdf'],
        ];
        if (!isset($mimeTypes[$ext])) {
            throw new InvalidArgumentException(__('errors.invalid_upload_content'));
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string)$finfo->buffer($content);
        if (!in_array($mime, $mimeTypes[$ext], true)) {
            throw new InvalidArgumentException(__('errors.invalid_upload_content'));
        }

        if ($ext !== 'pdf' && $ext !== 'svg' && getimagesizefromstring($content) === false) {
            throw new InvalidArgumentException(__('errors.invalid_upload_content'));
        }

        if ($ext === 'svg') {
            if (preg_match('/<\s*script\b|on[a-z]+\s*=|javascript\s*:/i', $content) === 1) {
                throw new InvalidArgumentException(__('errors.invalid_upload_content'));
            }
            $cleaned = SvgSanitizer::clean($content);
            if ($cleaned === '') {
                throw new InvalidArgumentException(__('errors.invalid_upload_content'));
            }
        }

        if ($ext === 'pdf' && (!str_starts_with($content, '%PDF-') || !str_contains(substr($content, -2048), '%%EOF'))) {
            throw new InvalidArgumentException(__('errors.invalid_upload_content'));
        }
    }

    public static function getDownloadHeaders(string $filename, string $mimeType = 'application/octet-stream'): array
    {
        $safeName = PathSanitizer::sanitizeFilename($filename);
        return [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'attachment; filename="' . $safeName . '"',
            'X-Content-Type-Options' => 'nosniff',
        ];
    }
}
