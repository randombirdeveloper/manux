<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Application\Service;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\SavedSearch;
use App\Domain\Entities\SavedSearchMatch;
use App\Domain\Entities\Thread;
use App\Domain\Repositories\SavedSearchRepositoryInterface;
use App\Infrastructure\Persistence\DatabaseSavedSearchRepository;

final class SavedSearchScannerService
{
    private EntityStoreInterface $entityStore;
    private SavedSearchRepositoryInterface $searchRepo;

    public function __construct(
        EntityStoreInterface|Connection|null $entityStoreOrConnection = null,
        ?SavedSearchRepositoryInterface $searchRepo = null
    ) {
        if ($entityStoreOrConnection instanceof EntityStoreInterface) {
            $this->entityStore = $entityStoreOrConnection;
        } elseif ($entityStoreOrConnection instanceof Connection) {
            $this->entityStore = new EntityManager($entityStoreOrConnection);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->entityStore = app(EntityStoreInterface::class);
        } else {
            $this->entityStore = new EntityManager();
        }

        $this->searchRepo = $searchRepo ?? (function_exists('app') && app()->has(SavedSearchRepositoryInterface::class)
            ? app(SavedSearchRepositoryInterface::class)
            : new DatabaseSavedSearchRepository($this->entityStore));
    }

    public function scanAll(string $tenantId = 'default'): int
    {
        $searches = $this->searchRepo->listActiveSearches($tenantId);
        $totalMatches = 0;

        foreach ($searches as $search) {
            if (!$search instanceof SavedSearch) {
                continue;
            }
            $totalMatches += $this->scanSearch($search, $tenantId);
        }

        return $totalMatches;
    }

    public function scanTenant(string $tenantId = 'default'): int
    {
        return $this->scanAll($tenantId);
    }

    public function scanSearch(SavedSearch $search, string $tenantId = 'default'): int
    {
        $lastId = $search->last_scanned_id;
        $criteria = $search->getCriteria();
        $queryText = isset($criteria['q']) ? trim((string)$criteria['q']) : (isset($criteria['query']) ? trim((string)$criteria['query']) : '');
        $categoryId = isset($criteria['category_id']) && is_numeric($criteria['category_id']) ? (int)$criteria['category_id'] : null;

        $queryCriteria = [
            'id' => ['>', $lastId],
        ];
        if ($categoryId !== null && $categoryId > 0) {
            $queryCriteria['category_id'] = $categoryId;
        }

        $allThreads = $this->entityStore->findBy(Thread::class, $queryCriteria, ['id' => 'ASC'], 50);
        $threads = [];
        foreach ($allThreads as $t) {
            if (!$t instanceof Thread || $t->deleted_at !== null || $t->is_private) {
                continue;
            }
            if ((int)$t->id > $lastId) {
                $threads[] = $t;
                if (count($threads) >= 50) {
                    break;
                }
            }
        }

        if (empty($threads)) {
            return 0;
        }

        $matches = [];
        $newLastId = $lastId;

        foreach ($threads as $thread) {
            $threadId = (int)$thread->id;
            if ($threadId > $newLastId) {
                $newLastId = $threadId;
            }

            if ($queryText !== '') {
                if (stripos((string)$thread->title, $queryText) === false) {
                    continue;
                }
            }

            $match = new SavedSearchMatch();
            $match->tenant_id = $tenantId;
            $match->saved_search_id = (int)$search->id;
            $match->search_revision = $search->revision;
            $match->result_type = 'thread';
            $match->result_id = $threadId;
            $match->created_at = date('Y-m-d H:i:s');
            $matches[] = $match;
        }

        $this->searchRepo->updateLastScannedId((int)$search->id, $newLastId);

        if (!empty($matches)) {
            $this->searchRepo->recordMatches($matches);

            if ($search->notify_in_app === 1) {
                $this->createInAppNotification($search, count($matches), $tenantId);
            }
        }

        return count($matches);
    }

    private function createInAppNotification(SavedSearch $search, int $count, string $tenantId): void
    {
        $now = date('Y-m-d H:i:s');
        $dataJson = json_encode([
            'saved_search_id' => $search->id,
            'search_name' => $search->name,
            'match_count' => $count,
            'tenant_id' => $tenantId,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        try {
            $this->entityStore->batchInsert('notifications', [[
                'user_id' => $search->user_id,
                'type' => 'saved_search_match',
                'data' => $dataJson,
                'is_read' => 0,
                'group_key' => 'saved_search:' . $search->id,
                'created_at' => $now,
            ]]);
        } catch (\Throwable $e) {
            error_log('[SavedSearchScannerService] notification creation error: ' . $e->getMessage());
        }
    }
}
