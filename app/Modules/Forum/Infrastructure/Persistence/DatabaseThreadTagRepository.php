<?php

declare(strict_types=1);

namespace App\Modules\Forum\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\ThreadTag;
use App\Domain\Repositories\ThreadTagRepositoryInterface as LegacyThreadTagRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadTagRepositoryInterface;

class DatabaseThreadTagRepository implements ThreadTagRepositoryInterface, LegacyThreadTagRepositoryInterface
{
    private EntityStoreInterface $entityStore;

    public function __construct(?EntityStoreInterface $entityStore = null)
    {
        $this->entityStore = $entityStore ?? app(EntityStoreInterface::class);
    }

    public function findTagIdsByThread(int $threadId): array
    {
        $records = $this->entityStore->findBy(ThreadTag::class, ['thread_id' => $threadId]);
        return array_map(static fn (ThreadTag $t): int => $t->tag_id, $records);
    }

    public function sync(int $threadId, array $tagIds): void
    {
        $this->entityStore->deleteWhere(ThreadTag::class, ['thread_id' => $threadId]);
        foreach ($tagIds as $tagId) {
            $item = new ThreadTag();
            $item->thread_id = $threadId;
            $item->tag_id = (int)$tagId;
            $this->entityStore->persist($item);
        }
        $this->entityStore->flush();
    }

    public function attach(int $threadId, int $tagId): void
    {
        if ($this->entityStore->exists(ThreadTag::class, ['thread_id' => $threadId, 'tag_id' => $tagId])) {
            return;
        }

        $item = new ThreadTag();
        $item->thread_id = $threadId;
        $item->tag_id = $tagId;
        $this->entityStore->save($item);
    }

    public function detach(int $threadId, int $tagId): void
    {
        $this->entityStore->deleteWhere(ThreadTag::class, ['thread_id' => $threadId, 'tag_id' => $tagId]);
    }
}
