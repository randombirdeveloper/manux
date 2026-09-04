<?php

declare(strict_types=1);

namespace App\Modules\Forum\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\PostRevision;
use App\Domain\Repositories\PostRevisionRepositoryInterface as LegacyPostRevisionRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRevisionRepositoryInterface;

class DatabasePostRevisionRepository implements PostRevisionRepositoryInterface, LegacyPostRevisionRepositoryInterface
{
    private EntityStoreInterface $entityStore;

    public function __construct(?EntityStoreInterface $entityStore = null)
    {
        $this->entityStore = $entityStore ?? app(EntityStoreInterface::class);
    }

    public function find(int $id): ?PostRevision
    {
        $result = $this->entityStore->find(PostRevision::class, $id);
        return $result instanceof PostRevision ? $result : null;
    }

    public function findAll(int $limit = 100): array
    {
        return $this->entityStore->findBy(PostRevision::class, [], ['id' => 'DESC'], $limit);
    }

    public function findByPost(int $postId): array
    {
        return $this->entityStore->findBy(PostRevision::class, ['post_id' => $postId], ['id' => 'DESC']);
    }

    public function findLatestByPost(int $postId): ?PostRevision
    {
        return $this->entityStore->findOneBy(PostRevision::class, ['post_id' => $postId], ['id' => 'DESC']);
    }

    public function save(PostRevision $revision): void
    {
        if ($revision->created_at === '') {
            $revision->created_at = date('Y-m-d H:i:s');
        }
        $this->entityStore->save($revision);
    }
}
