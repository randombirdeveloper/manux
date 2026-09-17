<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\SavedSearch;
use App\Domain\Entities\SavedSearchMatch;
use App\Domain\Entities\Thread;
use App\Domain\Repositories\SavedSearchRepositoryInterface;

final class DatabaseSavedSearchRepository implements SavedSearchRepositoryInterface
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

    public function listUserSearches(int $userId, string $tenantId = 'default'): array
    {
        return $this->entityStore->findBy(
            SavedSearch::class,
            ['user_id' => $userId, 'tenant_id' => $tenantId],
            ['id' => 'DESC']
        );
    }

    public function findSearch(int $id, int $userId, string $tenantId = 'default'): ?SavedSearch
    {
        $search = $this->entityStore->findOneBy(
            SavedSearch::class,
            ['id' => $id, 'user_id' => $userId, 'tenant_id' => $tenantId]
        );

        return $search instanceof SavedSearch ? $search : null;
    }

    public function createSearch(SavedSearch $search): void
    {
        $now = date('Y-m-d H:i:s');
        $search->created_at = $now;
        $search->updated_at = $now;

        $this->entityStore->save($search);
    }

    public function updateSearch(SavedSearch $search): void
    {
        $search->updated_at = date('Y-m-d H:i:s');

        $this->entityStore->save($search);
    }

    public function deleteSearch(int $id, int $userId, string $tenantId = 'default'): bool
    {
        $search = $this->findSearch($id, $userId, $tenantId);
        if (!$search instanceof SavedSearch) {
            return false;
        }

        $this->entityStore->deleteWhere(
            SavedSearchMatch::class,
            ['saved_search_id' => $id, 'tenant_id' => $tenantId]
        );

        $this->entityStore->delete($search);

        return true;
    }

    public function listActiveSearches(string $tenantId = 'default'): array
    {
        return $this->entityStore->findBy(
            SavedSearch::class,
            ['status' => \App\Domain\Enums\SavedSearchStatus::ACTIVE->value, 'tenant_id' => $tenantId],
            ['id' => 'ASC']
        );
    }

    public function recordMatches(array $matches): int
    {
        $count = 0;
        $now = date('Y-m-d H:i:s');

        foreach ($matches as $match) {
            if (!$match instanceof SavedSearchMatch) {
                continue;
            }

            $existing = $this->entityStore->findOneBy(SavedSearchMatch::class, [
                'saved_search_id' => $match->saved_search_id,
                'result_type' => $match->result_type,
                'result_id' => $match->result_id,
            ]);

            if ($existing instanceof SavedSearchMatch) {
                continue;
            }

            if (empty($match->created_at)) {
                $match->created_at = $now;
            }

            $this->entityStore->save($match);
            $count++;
        }

        return $count;
    }

    public function listMatches(int $savedSearchId, string $tenantId = 'default', int $limit = 50): array
    {
        $matches = $this->entityStore->findBy(
            SavedSearchMatch::class,
            [
                'saved_search_id' => $savedSearchId,
                'tenant_id' => $tenantId,
            ],
            ['id' => 'DESC'],
            $limit
        );

        $results = [];
        foreach ($matches as $m) {
            if (!$m instanceof SavedSearchMatch) {
                continue;
            }

            $thread = ($m->result_type === 'thread')
                ? $this->entityStore->find(Thread::class, (int)$m->result_id)
                : null;

            $results[] = [
                'id' => (int)$m->id,
                'saved_search_id' => (int)$m->saved_search_id,
                'result_type' => (string)$m->result_type,
                'result_id' => (int)$m->result_id,
                'title' => $thread instanceof Thread ? (string)$thread->title : '',
                'slug' => $thread instanceof Thread ? (string)$thread->slug : '',
                'notified_at' => $m->notified_at,
                'created_at' => (string)$m->created_at,
            ];
        }

        return $results;
    }

    public function updateLastScannedId(int $savedSearchId, int $lastId): void
    {
        $search = $this->entityStore->find(SavedSearch::class, $savedSearchId);
        if ($search instanceof SavedSearch) {
            $search->last_scanned_id = $lastId;
            $search->updated_at = date('Y-m-d H:i:s');
            $this->entityStore->save($search);
        }
    }
}
