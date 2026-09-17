<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\BookmarkCollection;
use App\Domain\Entities\BookmarkCollectionItem;
use App\Domain\Entities\BookmarkNote;
use App\Domain\Entities\Thread;
use App\Domain\Repositories\BookmarkCollectionRepositoryInterface;

final class DatabaseBookmarkCollectionRepository implements BookmarkCollectionRepositoryInterface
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

    public function listCollections(int $userId, string $tenantId = 'default'): array
    {
        return $this->entityStore->findBy(
            BookmarkCollection::class,
            ['user_id' => $userId, 'tenant_id' => $tenantId],
            ['id' => 'DESC']
        );
    }

    public function findCollection(int $collectionId, int $userId, string $tenantId = 'default'): ?BookmarkCollection
    {
        $col = $this->entityStore->findOneBy(
            BookmarkCollection::class,
            ['id' => $collectionId, 'user_id' => $userId, 'tenant_id' => $tenantId]
        );

        return $col instanceof BookmarkCollection ? $col : null;
    }

    public function createCollection(int $userId, string $name, string $tenantId = 'default'): BookmarkCollection
    {
        $now = date('Y-m-d H:i:s');
        $col = new BookmarkCollection();
        $col->tenant_id = $tenantId;
        $col->user_id = $userId;
        $col->name = $name;
        $col->created_at = $now;
        $col->updated_at = $now;

        $this->entityStore->save($col);

        return $col;
    }

    public function renameCollection(int $collectionId, int $userId, string $name, string $tenantId = 'default'): ?BookmarkCollection
    {
        $col = $this->findCollection($collectionId, $userId, $tenantId);
        if (!$col instanceof BookmarkCollection) {
            return null;
        }

        $col->name = $name;
        $col->updated_at = date('Y-m-d H:i:s');

        $this->entityStore->save($col);

        return $col;
    }

    public function deleteCollection(int $collectionId, int $userId, string $tenantId = 'default'): bool
    {
        $col = $this->findCollection($collectionId, $userId, $tenantId);
        if (!$col instanceof BookmarkCollection) {
            return false;
        }

        $this->entityStore->deleteWhere(
            BookmarkCollectionItem::class,
            ['collection_id' => $collectionId, 'tenant_id' => $tenantId]
        );

        $this->entityStore->delete($col);

        return true;
    }

    public function addItem(int $collectionId, int $userId, int $threadId, string $tenantId = 'default'): bool
    {
        $col = $this->findCollection($collectionId, $userId, $tenantId);
        if (!$col instanceof BookmarkCollection) {
            return false;
        }

        $existing = $this->entityStore->findOneBy(
            BookmarkCollectionItem::class,
            ['collection_id' => $collectionId, 'thread_id' => $threadId]
        );

        if ($existing instanceof BookmarkCollectionItem) {
            return true;
        }

        $item = new BookmarkCollectionItem();
        $item->tenant_id = $tenantId;
        $item->collection_id = $collectionId;
        $item->user_id = $userId;
        $item->thread_id = $threadId;
        $item->created_at = date('Y-m-d H:i:s');

        $this->entityStore->save($item);

        return true;
    }

    public function removeItem(int $collectionId, int $userId, int $threadId, string $tenantId = 'default'): bool
    {
        $deleted = $this->entityStore->deleteWhere(
            BookmarkCollectionItem::class,
            [
                'collection_id' => $collectionId,
                'user_id' => $userId,
                'thread_id' => $threadId,
                'tenant_id' => $tenantId,
            ]
        );

        return $deleted > 0;
    }

    public function listItems(int $collectionId, int $userId, string $tenantId = 'default'): array
    {
        $items = $this->entityStore->findBy(
            BookmarkCollectionItem::class,
            [
                'collection_id' => $collectionId,
                'user_id' => $userId,
                'tenant_id' => $tenantId,
            ],
            ['id' => 'DESC']
        );

        $results = [];
        foreach ($items as $item) {
            if (!$item instanceof BookmarkCollectionItem) {
                continue;
            }

            $thread = $this->entityStore->find(Thread::class, (int)$item->thread_id);

            $results[] = [
                'id' => (int)$item->id,
                'collection_id' => (int)$item->collection_id,
                'thread_id' => (int)$item->thread_id,
                'title' => $thread instanceof Thread ? (string)$thread->title : '',
                'slug' => $thread instanceof Thread ? (string)$thread->slug : '',
                'created_at' => (string)$item->created_at,
            ];
        }

        return $results;
    }

    public function getNote(int $userId, int $threadId, string $tenantId = 'default'): ?BookmarkNote
    {
        $note = $this->entityStore->findOneBy(
            BookmarkNote::class,
            [
                'user_id' => $userId,
                'thread_id' => $threadId,
                'tenant_id' => $tenantId,
            ]
        );

        return $note instanceof BookmarkNote ? $note : null;
    }

    public function saveNote(BookmarkNote $note): void
    {
        $now = date('Y-m-d H:i:s');
        $note->updated_at = $now;

        if ($note->id === null) {
            $existing = $this->getNote((int)$note->user_id, (int)$note->thread_id, (string)$note->tenant_id);
            if ($existing instanceof BookmarkNote) {
                $note->id = $existing->id;
            }
            if (empty($note->created_at)) {
                $note->created_at = $now;
            }
        }

        $this->entityStore->save($note);
    }
}
