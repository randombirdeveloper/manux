<?php

declare(strict_types=1);

namespace App\Modules\Experience\Domain\Repository;

interface AttachmentRepositoryInterface
{
    public function findById(int $id): ?object;

    public function findByPost(int $postId): array;

    public function findByThread(int $threadId): array;

    public function findByThreadActive(int $threadId): array;

    public function findPendingByUser(int $userId): array;

    public function findBy(array $criteria): array;

    public function save(object $attachment): void;

    public function delete(object $attachment): void;

    public function incrementDownloadCount(int $id): void;
}
