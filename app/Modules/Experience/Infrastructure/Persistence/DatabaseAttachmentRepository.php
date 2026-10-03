<?php

declare(strict_types=1);

namespace App\Modules\Experience\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Repositories\AttachmentRepositoryInterface as LegacyAttachmentRepositoryInterface;
use App\Modules\Experience\Domain\Repository\AttachmentRepositoryInterface;
use App\Plugins\AttachmentPlugin\Entities\Attachment;

class DatabaseAttachmentRepository implements AttachmentRepositoryInterface, LegacyAttachmentRepositoryInterface
{
    private EntityStoreInterface $entityStore;

    public function __construct(EntityStoreInterface|Connection|null $entityStoreOrConnection = null)
    {
        if ($entityStoreOrConnection instanceof EntityStoreInterface) {
            $this->entityStore = $entityStoreOrConnection;
        } elseif ($entityStoreOrConnection instanceof Connection) {
            $this->entityStore = new EntityManager($entityStoreOrConnection);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->entityStore = app(EntityStoreInterface::class);
        } else {
            $this->entityStore = new EntityManager();
        }
    }

    public function findById(int $id): ?object
    {
        return $this->entityStore->find(Attachment::class, $id);
    }

    public function findByPost(int $postId): array
    {
        return $this->entityStore->findBy(Attachment::class, ['post_id' => $postId], ['id' => 'ASC']);
    }

    public function findByThread(int $threadId): array
    {
        return $this->entityStore->findBy(Attachment::class, ['thread_id' => $threadId], ['id' => 'ASC']);
    }

    public function findByThreadActive(int $threadId): array
    {
        return $this->entityStore->findBy(Attachment::class, [
            'thread_id' => $threadId,
            'status' => \App\Domain\Enums\AttachmentStatus::ACTIVE->value,
        ], ['id' => 'ASC']);
    }

    public function findPendingByUser(int $userId): array
    {
        return $this->entityStore->findBy(Attachment::class, [
            'user_id' => $userId,
            'status' => \App\Domain\Enums\AttachmentStatus::PENDING->value,
        ], ['id' => 'ASC']);
    }

    public function findBy(array $criteria): array
    {
        return $this->entityStore->findBy(Attachment::class, $criteria);
    }

    public function save(object $attachment): void
    {
        $this->entityStore->save($attachment);
    }

    public function delete(object $attachment): void
    {
        $this->entityStore->delete($attachment);
        $this->entityStore->flush();
    }

    public function incrementDownloadCount(int $id): void
    {
        $attachment = $this->entityStore->find(Attachment::class, $id);
        if ($attachment instanceof Attachment) {
            $attachment->download_count = (int)$attachment->download_count + 1;
            $this->entityStore->save($attachment);
        }
    }
}
