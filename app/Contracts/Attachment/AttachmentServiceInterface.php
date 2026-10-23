<?php

declare(strict_types=1);

namespace App\Contracts\Attachment;

interface AttachmentServiceInterface
{
    public function bindAttachmentsToThread(array $attachmentIds, int $threadId, ?int $userId = null): void;

    public function storeUpload(int $userId, array $fileData, ?int $threadId = null, ?int $postId = null): mixed;

    public function getAttachmentsForThreadActive(int $threadId): array;

    public function deleteAttachment(int $id): bool;
}
