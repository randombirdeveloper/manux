<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\ThreadAdultContent;
use App\Domain\Repositories\ThreadAdultContentRepositoryInterface;

class EntityManagerThreadAdultContentRepository implements ThreadAdultContentRepositoryInterface
{
    public function __construct(
        private EntityStoreInterface $em
    ) {
    }

    public function find(int $id): ?object
    {
        return $this->em->find(ThreadAdultContent::class, $id);
    }

    public function findAll(): array
    {
        return $this->em->findAll(ThreadAdultContent::class);
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->em->findBy(ThreadAdultContent::class, $criteria, $orderBy ?? [], $limit, $offset);
    }

    public function findOneBy(array $criteria): ?object
    {
        $res = $this->findBy($criteria, null, 1);
        return $res[0] ?? null;
    }

    public function save(object $entity): void
    {
        $this->em->save($entity);
    }

    public function delete(object $entity): void
    {
        $this->em->delete($entity);
    }

    public function findByThread(int $threadId): ?ThreadAdultContent
    {
        $res = $this->findOneBy(['thread_id' => $threadId]);
        return $res instanceof ThreadAdultContent ? $res : null;
    }

    public function isAdult(int $threadId): bool
    {
        $content = $this->findByThread($threadId);
        return $content !== null && $content->is_adult;
    }

    public function setAdult(int $threadId, bool $isAdult, ?int $markedBy = null): void
    {
        $existing = $this->findByThread($threadId);
        if ($existing instanceof ThreadAdultContent) {
            $existing->is_adult = $isAdult;
            $existing->marked_by = $markedBy;
            $existing->updated_at = date('Y-m-d H:i:s');
            $this->em->save($existing);
            return;
        }

        $new = new ThreadAdultContent();
        $new->thread_id = $threadId;
        $new->is_adult = $isAdult;
        $new->marked_by = $markedBy;
        $this->em->save($new);
    }

    public function getAdultThreadIds(array $threadIds): array
    {
        if (empty($threadIds)) {
            return [];
        }

        $records = $this->findBy(['thread_id' => $threadIds, 'is_adult' => 1]);
        $ids = [];
        foreach ($records as $r) {
            if ($r instanceof ThreadAdultContent) {
                $ids[] = $r->thread_id;
            }
        }
        return $ids;
    }
}
