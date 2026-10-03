<?php

declare(strict_types=1);

namespace App\Infrastructure\Services\Media;

use App\Application\Contracts\EditorMediaServiceInterface;
use App\Application\DTOs\EditorMedia;
use App\Contracts\Attachment\AttachmentServiceInterface;
use App\Exceptions\ValidationException;
use App\Modules\Experience\Domain\Repository\AttachmentRepositoryInterface;
use App\Plugins\AttachmentPlugin\Entities\Attachment;
use App\Plugins\AttachmentPlugin\Services\AttachmentService;

final class EditorMediaService implements EditorMediaServiceInterface
{
    private AttachmentServiceInterface $attachmentService;
    private ?AttachmentRepositoryInterface $repository = null;

    public function __construct(
        ?AttachmentServiceInterface $attachmentService = null,
        ?AttachmentRepositoryInterface $repository = null
    ) {
        $this->attachmentService = $attachmentService ?? (function_exists('app') && app()->has(AttachmentServiceInterface::class) ? app(AttachmentServiceInterface::class) : new AttachmentService());
        if ($repository !== null) {
            $this->repository = $repository;
        } elseif (function_exists('app') && app()->has(AttachmentRepositoryInterface::class)) {
            $this->repository = app(AttachmentRepositoryInterface::class);
        }
    }

    public function uploadFile(array $fileData, ?int $userId = null, string $tenantId = 'default'): EditorMedia
    {
        $uid = $userId ?? (function_exists('current_user_id') ? current_user_id() ?? 0 : 0);
        $attachment = $this->attachmentService->storeUpload($uid, $fileData);

        $urls = [
            'original' => '/attachments/' . $attachment->id . '/image/original',
            'thumbnail' => '/attachments/' . $attachment->id . '/image/320.webp',
        ];

        return EditorMedia::create([
            'id' => $attachment->id,
            'kind' => $attachment->is_image ? 'image' : 'attachment',
            'name' => $attachment->file_name,
            'size' => $attachment->file_size,
            'mime_type' => $attachment->mime_type,
            'status' => 'pending',
            'urls' => $urls,
            'alt' => pathinfo($attachment->file_name, PATHINFO_FILENAME),
        ]);
    }

    public function uploadBase64(string $base64Data, string $filename = 'image.png', ?int $userId = null, string $tenantId = 'default'): EditorMedia
    {
        if (!preg_match('/^data:image\/(png|jpeg|gif|webp);base64,(.+)$/', $base64Data, $matches)) {
            throw new ValidationException(['file' => [__('plugins.rich_editor.invalid_file_type')]]);
        }

        $ext = $matches[1];
        $decoded = base64_decode($matches[2], true);
        if ($decoded === false || strlen($decoded) === 0) {
            throw new ValidationException(['file' => [__('plugins.rich_editor.upload_failed')]]);
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'rich_img_');
        file_put_contents($tmpFile, $decoded);

        $fileData = [
            'name' => pathinfo($filename, PATHINFO_FILENAME) . '.' . $ext,
            'tmp_name' => $tmpFile,
            'size' => strlen($decoded),
            'type' => 'image/' . $ext,
            'error' => UPLOAD_ERR_OK,
        ];

        try {
            return $this->uploadFile($fileData, $userId, $tenantId);
        } finally {
            if (file_exists($tmpFile)) {
                @unlink($tmpFile);
            }
        }
    }

    public function deleteMedia(int $attachmentId, ?int $userId = null, bool $isAdmin = false, string $tenantId = 'default'): bool
    {
        if ($this->repository !== null) {
            $attachment = $this->repository->findById($attachmentId);
            if (!$attachment instanceof Attachment) {
                return false;
            }
            if (!$isAdmin && $userId !== null && (int)$attachment->user_id !== $userId) {
                return false;
            }
        }

        return $this->attachmentService->deleteAttachment($attachmentId);
    }

    public function cleanupPending(int $olderThanHours = 24): int
    {
        $deleted = 0;
        if ($this->repository === null) {
            return 0;
        }

        $cutoff = date('Y-m-d H:i:s', time() - ($olderThanHours * 3600));
        $pending = $this->repository->findBy([
            'status' => \App\Domain\Enums\AttachmentStatus::PENDING->value,
            'created_at' => ['operator' => '<', 'value' => $cutoff],
        ]);

        foreach ($pending as $att) {
            if ($this->attachmentService->deleteAttachment((int)$att->id)) {
                $deleted++;
            }
        }

        return $deleted;
    }
}
