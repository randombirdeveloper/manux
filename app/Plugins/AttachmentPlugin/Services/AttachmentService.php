<?php

declare(strict_types=1);

namespace App\Plugins\AttachmentPlugin\Services;

use App\Contracts\Attachment\AttachmentServiceInterface;
use App\Exceptions\ValidationException;
use App\Modules\Experience\Domain\Repository\AttachmentRepositoryInterface;
use App\Plugins\AttachmentPlugin\Entities\Attachment;
use App\Queue\Jobs\ProcessMediaUploadJob;
use App\Queue\QueueInterface;
use App\Settings\SettingsSchemaManager;
use Throwable;

final class AttachmentService implements AttachmentServiceInterface
{
    private ?AttachmentRepositoryInterface $repository = null;
    private SettingsSchemaManager $settings;
    private string $storageDir;

    public function __construct(
        ?AttachmentRepositoryInterface $repository = null,
        ?SettingsSchemaManager $settings = null,
        ?string $storageDir = null,
        private readonly ?QueueInterface $queue = null
    ) {
        if ($repository !== null) {
            $this->repository = $repository;
        } elseif (function_exists('app') && app()->has(AttachmentRepositoryInterface::class)) {
            $this->repository = app(AttachmentRepositoryInterface::class);
        }

        $this->settings = $settings ?? (function_exists('app') && app()->has(SettingsSchemaManager::class) ? app(SettingsSchemaManager::class) : new SettingsSchemaManager());
        $this->storageDir = $storageDir ?? \App\Core\Path::storage('attachments');
        if (!is_dir($this->storageDir)) {
            @mkdir($this->storageDir, 0775, true);
        }
    }

    public function storeUpload(int $userId, array $fileData, ?int $threadId = null, ?int $postId = null): Attachment
    {
        $originalName = (string)($fileData['name'] ?? 'file');
        $tmpPath = (string)($fileData['tmp_name'] ?? '');
        $size = (int)($fileData['size'] ?? 0);
        $mime = (string)($fileData['type'] ?? 'application/octet-stream');

        $maxSizeMb = (int)$this->settings->getSetting('attachment_max_size_mb', 10);
        $maxSizeBytes = $maxSizeMb * 1024 * 1024;

        if ($size > $maxSizeBytes) {
            throw new ValidationException(['file' => [__('plugins.attachment.file_too_large', ['max' => $maxSizeMb])]]);
        }

        $allowedExts = array_map('trim', explode(',', strtolower((string)$this->settings->getSetting('attachment_allowed_exts', 'png,jpg,jpeg,webp,avif,gif,pdf,zip,txt'))));
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        $safeMimeMap = [
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'avif' => 'image/avif',
            'gif' => 'image/gif',
            'pdf' => 'application/pdf',
            'zip' => 'application/zip',
            'txt' => 'text/plain',
        ];

        if ($ext === '' || !isset($safeMimeMap[$ext]) || !in_array($ext, $allowedExts, true)) {
            throw new ValidationException(['file' => [__('plugins.attachment.invalid_extension', ['ext' => $ext])]]);
        }

        if ($tmpPath !== '' && file_exists($tmpPath)) {
            $rawContent = (string)file_get_contents($tmpPath, false, null, 0, 65536);
            if (preg_match('/<\?(?:php|=)|<script\s+language\s*=\s*["\']?php/i', $rawContent) === 1) {
                throw new ValidationException(['file' => [__('errors.invalid_upload_content')]]);
            }
        }

        $mime = $safeMimeMap[$ext];
        $hash = file_exists($tmpPath) ? hash_file('sha256', $tmpPath) : hash('sha256', uniqid('', true));
        $savedFileName = $hash . ($ext !== '' ? ".{$ext}" : '');
        $destination = "{$this->storageDir}/{$savedFileName}";

        if (file_exists($tmpPath)) {
            if (is_uploaded_file($tmpPath)) {
                move_uploaded_file($tmpPath, $destination);
            } else {
                copy($tmpPath, $destination);
            }
        } else {
            file_put_contents($destination, '');
        }

        $attachment = new Attachment();
        $attachment->user_id = $userId;
        $attachment->thread_id = $threadId;
        $attachment->post_id = $postId;
        $attachment->file_name = htmlspecialchars(basename($originalName), ENT_QUOTES, 'UTF-8');
        $attachment->file_path = $savedFileName;
        $attachment->file_size = $size;
        $attachment->mime_type = $mime;
        $attachment->file_hash = (string)$hash;
        $attachment->original_name = $originalName;
        $attachment->extension = $ext !== '' ? $ext : null;
        $attachment->is_image = str_starts_with($mime, 'image/') ? 1 : 0;
        $attachment->status = \App\Domain\Enums\AttachmentStatus::PENDING->value;

        $this->repository->save($attachment);

        if (str_starts_with($mime, 'image/') && $this->queue !== null) {
            try {
                $this->queue->push(new ProcessMediaUploadJob($destination), 'media');
            } catch (Throwable $exception) {
                error_log($exception->getMessage());
            }
        }

        return $attachment;
    }

    public function bindAttachmentsToThread(array $attachmentIds, int $threadId, ?int $userId = null): void
    {
        foreach ($attachmentIds as $id) {
            $attachment = $this->getAttachment((int)$id);
            if ($attachment instanceof Attachment) {
                if ($userId !== null && (int)$attachment->user_id !== $userId) {
                    continue;
                }
                if ($attachment->thread_id !== null && (int)$attachment->thread_id > 0 && (int)$attachment->thread_id !== $threadId) {
                    continue;
                }
                $attachment->thread_id = $threadId;
                $attachment->status = \App\Domain\Enums\AttachmentStatus::ACTIVE->value;
                $this->repository->save($attachment);
            }
        }
    }

    public function getThumbnailSizes(): array
    {
        $raw = (string)$this->settings->getSetting('attachment_thumbnail_sizes', '320,640,1280');
        return array_values(array_filter(array_map('intval', explode(',', $raw))));
    }

    public function getCdnUrl(): ?string
    {
        $enabled = (bool)$this->settings->getSetting('attachment_cdn_enabled', 0);
        if (!$enabled) {
            return null;
        }
        $url = (string)$this->settings->getSetting('attachment_cdn_url', '');
        return $url !== '' ? rtrim($url, '/') : null;
    }

    public function getDownloadUrl(Attachment $attachment): string
    {
        $cdn = $this->getCdnUrl();
        $path = '/attachments/' . (int)$attachment->id . '/download';
        return $cdn !== null ? $cdn . $path : $path;
    }

    public function getAttachment(int $id): ?Attachment
    {
        $res = $this->repository->findById($id);
        return $res instanceof Attachment ? $res : null;
    }

    public function getAttachmentsForPost(int $postId): array
    {
        return $this->repository->findByPost($postId);
    }

    public function getAttachmentsForThread(int $threadId): array
    {
        return $this->repository->findByThread($threadId);
    }

    public function getAttachmentsForThreadActive(int $threadId): array
    {
        $all = $this->getAttachmentsForThread($threadId);
        return array_values(array_filter($all, static function ($attachment): bool {
            if (method_exists($attachment, 'isActive')) {
                return $attachment->isActive();
            }
            return ($attachment->status ?? null) === \App\Domain\Enums\AttachmentStatus::ACTIVE->value;
        }));
    }

    public function incrementDownloadCount(int $id): void
    {
        $this->repository->incrementDownloadCount($id);
    }

    public function getAbsolutePath(Attachment $attachment): ?string
    {
        $path = "{$this->storageDir}/{$attachment->file_path}";
        return file_exists($path) ? $path : null;
    }

    public function getImagePath(Attachment $attachment, int|string $width, string $format): ?string
    {
        if (!str_starts_with($attachment->mime_type, 'image/')) {
            return null;
        }
        if ($width === 'original') {
            return $this->getAbsolutePath($attachment);
        }
        if (!in_array((int)$width, [320, 640, 1280], true) || !in_array($format, ['webp', 'avif'], true)) {
            return null;
        }
        $extension = pathinfo($attachment->file_path, PATHINFO_EXTENSION);
        $suffix = $extension !== '' ? '.' . $extension : '';
        $base = $extension !== '' ? substr($attachment->file_path, 0, -strlen($suffix)) : $attachment->file_path;
        $path = $this->storageDir . '/' . $base . '-' . (int)$width . '.' . $format;
        return is_file($path) ? $path : null;
    }

    public function getImageUrls(Attachment $attachment): array
    {
        $result = ['webp' => [], 'avif' => []];
        foreach (['webp', 'avif'] as $format) {
            foreach ([320, 640, 1280] as $width) {
                if ($this->getImagePath($attachment, $width, $format) !== null) {
                    $result[$format][$width] = '/attachments/' . (int)$attachment->id . '/image/' . $width . '.' . $format;
                }
            }
        }
        return $result;
    }

    public function deleteAttachment(int $id): bool
    {
        $attachment = $this->getAttachment($id);
        if ($attachment instanceof Attachment) {
            $path = "{$this->storageDir}/{$attachment->file_path}";
            if (file_exists($path)) {
                $deleted = @unlink($path);
                if (!$deleted && file_exists($path)) {
                    error_log((string)__('errors.internal_error') . ": {$path}");
                }
            }
            foreach (['webp', 'avif'] as $format) {
                foreach ([320, 640, 1280] as $width) {
                    $variant = $this->getImagePath($attachment, $width, $format);
                    if ($variant !== null && file_exists($variant)) {
                        $deletedVariant = @unlink($variant);
                        if (!$deletedVariant && file_exists($variant)) {
                            error_log((string)__('errors.internal_error') . ": {$variant}");
                        }
                    }
                }
            }
            if ($this->repository !== null) {
                $this->repository->delete($attachment);
            }
            return true;
        }
        return false;
    }
}
