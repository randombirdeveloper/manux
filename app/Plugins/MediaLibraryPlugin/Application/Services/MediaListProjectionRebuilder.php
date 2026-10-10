<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Application\Services;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaListProjectionRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence\PdoMediaListProjectionRepository;
use PDO;

class MediaListProjectionRebuilder
{
    private MediaListProjectionRepositoryInterface $repo;

    public function __construct(
        MediaListProjectionRepositoryInterface|Connection|PDO|MemoryPdo|null $repoOrConnection = null,
        PDO|MemoryPdo|null $pdo = null
    ) {
        if ($repoOrConnection instanceof MediaListProjectionRepositoryInterface) {
            $this->repo = $repoOrConnection;
        } else {
            $this->repo = new PdoMediaListProjectionRepository(
                $repoOrConnection instanceof Connection ? $repoOrConnection : null,
                $pdo ?? ($repoOrConnection instanceof PDO || $repoOrConnection instanceof MemoryPdo ? $repoOrConnection : null)
            );
        }
    }

    public function rebuildForCustomList(int $listId, string $tenantId = 'default'): void
    {
        $list = $this->repo->getCustomListRow($listId, $tenantId);

        if (!$list) {
            $this->deleteForList('collection', $listId, $tenantId);
            return;
        }

        $items = $this->repo->getCustomListItems($listId);

        $entriesCount = count($items);
        $animeCount = 0;
        $mangaCount = 0;
        $firstItemCover = null;
        $firstItemCoverEntryId = null;
        $coverEntryCover = null;
        $coverEntryId = !empty($list['cover_entry_id']) ? (int)$list['cover_entry_id'] : null;

        foreach ($items as $item) {
            $type = (string)($item['type'] ?? '');
            if ($type === 'anime') {
                $animeCount++;
            } elseif ($type === 'manga') {
                $mangaCount++;
            }

            $img = !empty($item['cover_image']) ? (string)$item['cover_image'] : null;
            if ($firstItemCover === null && $img !== null) {
                $firstItemCover = $img;
                $firstItemCoverEntryId = (int)$item['media_item_id'];
            }

            if ($coverEntryId !== null && (int)$item['media_item_id'] === $coverEntryId && $img !== null) {
                $coverEntryCover = $img;
            }
        }

        $resolvedCover = null;
        $resolvedCoverEntryId = null;
        if (!empty($list['cover_image_path'])) {
            $resolvedCover = (string)$list['cover_image_path'];
            $resolvedCoverEntryId = $coverEntryId;
        } elseif ($coverEntryCover !== null) {
            $resolvedCover = $coverEntryCover;
            $resolvedCoverEntryId = $coverEntryId;
        } elseif ($firstItemCover !== null) {
            $resolvedCover = $firstItemCover;
            $resolvedCoverEntryId = $firstItemCoverEntryId;
        }

        if ($resolvedCoverEntryId !== $coverEntryId) {
            $coverEntryId = $resolvedCoverEntryId;
        }

        $likeCount = $this->repo->getLikeCount('collection', $listId, $tenantId);

        $this->repo->upsertDiscoveryRecord([
            'tenant_id' => $tenantId,
            'list_kind' => 'collection',
            'list_id' => $listId,
            'owner_user_id' => (int)$list['user_id'],
            'title' => (string)$list['title'],
            'slug' => (string)$list['slug'],
            'description' => $list['description'] !== null ? (string)$list['description'] : null,
            'visibility' => (string)($list['visibility'] ?? 'public'),
            'cover_image_path' => $resolvedCover,
            'cover_entry_id' => $resolvedCoverEntryId,
            'entries_count' => $entriesCount,
            'anime_count' => $animeCount,
            'manga_count' => $mangaCount,
            'like_count' => $likeCount,
            'created_at' => (string)$list['created_at'],
            'updated_at' => (string)$list['updated_at'],
        ]);

        $this->repo->updateCustomListCoverAndCount($listId, $coverEntryId, $entriesCount);
    }

    public function rebuildForTierList(int $tierListId, string $tenantId = 'default'): void
    {
        $tierList = $this->repo->getTierListRow($tierListId, $tenantId);

        if (!$tierList) {
            $this->deleteForList('tier', $tierListId, $tenantId);
            return;
        }

        $tiersJson = (string)($tierList['tiers_json'] ?? '');
        $data = json_decode($tiersJson, true);

        $mediaIds = [];
        if (is_array($data)) {
            $rows = $data['rows'] ?? $data['tiers'] ?? [];
            if (is_array($rows)) {
                foreach ($rows as $row) {
                    $itemIds = $row['item_ids'] ?? $row['items'] ?? [];
                    if (is_array($itemIds)) {
                        foreach ($itemIds as $item) {
                            if (is_numeric($item)) {
                                $mediaIds[] = (int)$item;
                            } elseif (is_array($item) && isset($item['id']) && is_numeric($item['id'])) {
                                $mediaIds[] = (int)$item['id'];
                            }
                        }
                    }
                }
            }
            $pool = $data['pool'] ?? $data['entry_pool'] ?? [];
            if (is_array($pool)) {
                foreach ($pool as $item) {
                    if (is_numeric($item)) {
                        $mediaIds[] = (int)$item;
                    } elseif (is_array($item) && isset($item['id']) && is_numeric($item['id'])) {
                        $mediaIds[] = (int)$item['id'];
                    }
                }
            }
        }

        $uniqueMediaIds = array_values(array_unique($mediaIds));
        $entriesCount = count($uniqueMediaIds);
        $animeCount = 0;
        $mangaCount = 0;
        $firstCover = null;
        $firstCoverEntryId = null;
        $coverEntryCover = null;
        $coverEntryId = !empty($tierList['cover_entry_id']) ? (int)$tierList['cover_entry_id'] : null;

        if ($uniqueMediaIds !== []) {
            $mediaItems = $this->repo->getMediaItemsByIds($uniqueMediaIds);

            foreach ($mediaItems as $mItem) {
                $mId = (int)$mItem['id'];
                $mType = (string)($mItem['type'] ?? '');
                if ($mType === 'anime') {
                    $animeCount++;
                } elseif ($mType === 'manga') {
                    $mangaCount++;
                }

                $img = !empty($mItem['cover_image']) ? (string)$mItem['cover_image'] : null;
                if ($firstCover === null && $img !== null) {
                    $firstCover = $img;
                    $firstCoverEntryId = $mId;
                }

                if ($coverEntryId !== null && $mId === $coverEntryId && $img !== null) {
                    $coverEntryCover = $img;
                }
            }
        }

        $resolvedCover = null;
        $resolvedCoverEntryId = null;
        if (!empty($tierList['cover_image_path'])) {
            $resolvedCover = (string)$tierList['cover_image_path'];
            $resolvedCoverEntryId = $coverEntryId;
        } elseif ($coverEntryCover !== null) {
            $resolvedCover = $coverEntryCover;
            $resolvedCoverEntryId = $coverEntryId;
        } elseif ($firstCover !== null) {
            $resolvedCover = $firstCover;
            $resolvedCoverEntryId = $firstCoverEntryId;
        }

        if ($resolvedCoverEntryId !== $coverEntryId) {
            $this->repo->updateTierListCover($tierListId, $resolvedCoverEntryId);
            $coverEntryId = $resolvedCoverEntryId;
        }

        $likeCount = $this->repo->getLikeCount('tier', $tierListId, $tenantId);

        $this->repo->upsertDiscoveryRecord([
            'tenant_id' => $tenantId,
            'list_kind' => 'tier',
            'list_id' => $tierListId,
            'owner_user_id' => (int)$tierList['user_id'],
            'title' => (string)$tierList['title'],
            'slug' => (string)$tierList['slug'],
            'description' => $tierList['description'] !== null ? (string)$tierList['description'] : null,
            'visibility' => (string)($tierList['visibility'] ?? 'public'),
            'cover_image_path' => $resolvedCover,
            'cover_entry_id' => $resolvedCoverEntryId,
            'entries_count' => $entriesCount,
            'anime_count' => $animeCount,
            'manga_count' => $mangaCount,
            'like_count' => $likeCount,
            'created_at' => (string)$tierList['created_at'],
            'updated_at' => (string)$tierList['updated_at'],
        ]);
    }

    public function deleteForList(string $kind, int $listId, string $tenantId = 'default'): void
    {
        $this->repo->deleteDiscoveryRecord($kind, $listId, $tenantId);
        $this->repo->deleteLikesForList($kind, $listId, $tenantId);
    }

    public function rebuildAll(?string $tenantId = null, int $batchSize = 100): int
    {
        $rebuilt = 0;

        $customLists = $this->repo->getAllCustomLists($tenantId);
        foreach ($customLists as $cl) {
            $this->rebuildForCustomList((int)$cl['id'], (string)$cl['tenant_id']);
            $rebuilt++;
        }

        $tierLists = $this->repo->getAllTierLists($tenantId);
        foreach ($tierLists as $tl) {
            $this->rebuildForTierList((int)$tl['id'], (string)$tl['tenant_id']);
            $rebuilt++;
        }

        return $rebuilt;
    }
}
