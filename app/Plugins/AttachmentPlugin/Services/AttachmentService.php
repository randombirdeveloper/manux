<?php

declare(strict_types=1);

namespace App\Plugins\AttachmentPlugin\Services;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Exceptions\ValidationException;
use App\Plugins\AttachmentPlugin\Entities\Attachment;
use App\Settings\SettingsSchemaManager;

final class AttachmentService
{
    private EntityStoreInterface $em;
    private Connection $connection;
    private SettingsSchemaManager $settings;
    private string $storageDir;

    public function __construct(
        ?EntityStoreInterface $em = null,
        ?Connection $connection = null,
        ?SettingsSchemaManager $settings = null,
        ?string $storageDir = null
    ) {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : null);
        $this->connection = $connection ?? (app()->has(Connection::class) ? app(Connection::class) : new Connection());
        $this->settings = $settings ?? new SettingsSchemaManager();
        $this->storageDir = $storageDir ?? dirname(__DIR__, 4) . '/storage/attachments';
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

        $allowedExts = explode(',', strtolower((string)$this->settings->getSetting('attachment_allowed_exts', 'png,jpg,jpeg,webp,gif,pdf,zip,txt')));
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if (!in_array($ext, array_map('trim', $allowedExts), true)) {
            throw new ValidationException(['file' => [__('plugins.attachment.invalid_extension', ['ext' => $ext])]]);
        }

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

        $this->em->persist($attachment);
        $this->em->flush();

        return $attachment;
    }

    public function getAttachment(int $id): ?Attachment
    {
        $res = $this->em->find(Attachment::class, $id);
        return $res instanceof Attachment ? $res : null;
    }

    public function getAttachmentsForPost(int $postId): array
    {
        return $this->em->findBy(Attachment::class, ['post_id' => $postId], ['id' => 'ASC']);
    }

    public function getAttachmentsForThread(int $threadId): array
    {
        return $this->em->findBy(Attachment::class, ['thread_id' => $threadId], ['id' => 'ASC']);
    }

    public function incrementDownloadCount(int $id): void
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare("UPDATE `attachments` SET `download_count` = `download_count` + 1 WHERE `id` = ?");
        if ($stmt !== false) {
            $stmt->execute([$id]);
        }
    }

    public function getAbsolutePath(Attachment $attachment): ?string
    {
        $path = "{$this->storageDir}/{$attachment->file_path}";
        return file_exists($path) ? $path : null;
    }

    public function deleteAttachment(int $id): bool
    {
        $attachment = $this->getAttachment($id);
        if ($attachment instanceof Attachment) {
            $path = "{$this->storageDir}/{$attachment->file_path}";
            if (file_exists($path)) {
                @unlink($path);
            }
            $this->em->delete($attachment);
            $this->em->flush();
            return true;
        }
        return false;
    }
}
