<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\Expression;
use App\Database\Query\JoinClause;
use App\Database\Query\QueryBuilder;
use App\Plugins\MediaLibraryPlugin\Application\DTOs\MediaListCardDTO;
use App\Plugins\MediaLibraryPlugin\Application\DTOs\MediaListDiscoveryFilters;
use App\Plugins\MediaLibraryPlugin\Application\DTOs\PaginatedMediaLists;
use App\Plugins\MediaLibraryPlugin\Application\Services\MediaPolicyService;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaListDiscoveryRepositoryInterface;
use PDO;

class PdoMediaListDiscoveryRepository implements MediaListDiscoveryRepositoryInterface
{
    private Connection $connection;
    private MediaPolicyService $policyService;

    public function __construct(?Connection $connection = null, PDO|MemoryPdo|null $pdo = null, ?MediaPolicyService $policyService = null)
    {
        if ($connection !== null) {
            $this->connection = $connection;
        } elseif ($pdo !== null) {
            $this->connection = new Connection($pdo);
        } else {
            $this->connection = function_exists('app') && app()->has(Connection::class) ? app(Connection::class) : new Connection();
        }
        $this->policyService = $policyService ?? new MediaPolicyService();
    }

    public function paginate(MediaListDiscoveryFilters $filters, int $viewerUserId, ?int $viewerRoleId, string $tenantId = 'default'): PaginatedMediaLists
    {
        return $this->queryLists($filters, $viewerUserId, null, $tenantId);
    }

    public function getUserLists(int $ownerUserId, MediaListDiscoveryFilters $filters, int $viewerUserId, ?int $viewerRoleId, string $tenantId = 'default'): PaginatedMediaLists
    {
        return $this->queryLists($filters, $viewerUserId, $ownerUserId, $tenantId);
    }

    private function queryLists(MediaListDiscoveryFilters $filters, int $viewerUserId, ?int $ownerUserId, string $tenantId): PaginatedMediaLists
    {
        $tierListsAvailable = $this->isTierListPluginAvailable();

        if ($filters->getKind() === 'tier' && !$tierListsAvailable) {
            return new PaginatedMediaLists([], 0, $filters->getPage(), $filters->getPerPage(), 1, $filters, ['tier_lists' => false]);
        }

        $qb = (new QueryBuilder($this->connection))
            ->table('media_list_discovery_index', 'idx')
            ->join('users as u', 'u.id', '=', 'idx.owner_user_id')
            ->leftJoin('user_privacy_settings as ups', 'ups.user_id', '=', 'idx.owner_user_id');

        MediaListDiscoveryQueryBuilder::applyWhere($qb, $filters, $viewerUserId, $ownerUserId, $tenantId, $tierListsAvailable);

        $total = (clone $qb)->count('idx.id');

        $perPage = $filters->getPerPage();
        $lastPage = max(1, (int)ceil($total / $perPage));
        $page = min($filters->getPage(), $lastPage);
        $offset = ($page - 1) * $perPage;

        MediaListDiscoveryQueryBuilder::applySort($qb, $filters->getSort());

        if ($viewerUserId > 0) {
            $qb->leftJoin('media_list_likes as mll', function (JoinClause $j) use ($viewerUserId): void {
                $j->on('mll.tenant_id', '=', 'idx.tenant_id')
                  ->on('mll.list_kind', '=', 'idx.list_kind')
                  ->on('mll.list_id', '=', 'idx.list_id')
                  ->where('mll.user_id', '=', $viewerUserId);
            });
            $qb->select('idx.*', 'u.username', 'u.avatar AS user_avatar', new Expression('(CASE WHEN mll.id IS NOT NULL THEN 1 ELSE 0 END) AS is_liked_by_viewer'));
        } else {
            $qb->select('idx.*', 'u.username', 'u.avatar AS user_avatar', new Expression('0 AS is_liked_by_viewer'));
        }

        $qb->limit($perPage)->offset($offset);
        $fetched = $qb->get();
        $rows = $this->attachCollageMetadata($fetched);

        $cards = array_map(fn ($row) => MediaListCardHydrator::hydrate($row), $rows);

        return new PaginatedMediaLists($cards, $total, $page, $perPage, $lastPage, $filters, ['tier_lists' => $tierListsAvailable]);
    }

    public function findCard(string $kind, int $id, int $viewerUserId, ?int $viewerRoleId, string $tenantId = 'default'): ?MediaListCardDTO
    {
        $qb = (new QueryBuilder($this->connection))
            ->table('media_list_discovery_index', 'idx')
            ->join('users as u', 'u.id', '=', 'idx.owner_user_id')
            ->where('idx.tenant_id', '=', $tenantId)
            ->where('idx.list_kind', '=', $kind)
            ->where('idx.list_id', '=', $id);

        if ($viewerUserId > 0) {
            $qb->leftJoin('media_list_likes as mll', function (JoinClause $j) use ($viewerUserId): void {
                $j->on('mll.tenant_id', '=', 'idx.tenant_id')
                  ->on('mll.list_kind', '=', 'idx.list_kind')
                  ->on('mll.list_id', '=', 'idx.list_id')
                  ->where('mll.user_id', '=', $viewerUserId);
            });
            $qb->select('idx.*', 'u.username', 'u.avatar AS user_avatar', new Expression('(CASE WHEN mll.id IS NOT NULL THEN 1 ELSE 0 END) AS is_liked_by_viewer'));
        } else {
            $qb->select('idx.*', 'u.username', 'u.avatar AS user_avatar', new Expression('0 AS is_liked_by_viewer'));
        }

        $row = $qb->first();

        if (!$row) {
            return null;
        }

        $ownerId = (int)$row['owner_user_id'];
        $visibility = (string)$row['visibility'];

        if ($visibility === 'private' && $viewerUserId !== $ownerId) {
            return null;
        }

        if ($viewerUserId !== $ownerId && $visibility === 'friends_only') {
            if ($viewerUserId <= 0) {
                return null;
            }
            $isFriend = (new QueryBuilder($this->connection))
                ->table('user_friendships', 'uf')
                ->where(function (QueryBuilder $q) use ($viewerUserId, $ownerId): void {
                    $q->where(function (QueryBuilder $sub) use ($viewerUserId, $ownerId): void {
                        $sub->where('uf.requester_id', '=', $viewerUserId)
                            ->where('uf.addressee_id', '=', $ownerId);
                    })->orWhere(function (QueryBuilder $sub) use ($viewerUserId, $ownerId): void {
                        $sub->where('uf.requester_id', '=', $ownerId)
                            ->where('uf.addressee_id', '=', $viewerUserId);
                    });
                })
                ->where(function (QueryBuilder $q): void {
                    $q->where('uf.status', '=', 1)
                      ->orWhere('uf.status', '=', 'accepted');
                })
                ->exists();

            if (!$isFriend) {
                return null;
            }
        }

        $enriched = $this->attachCollageMetadata([$row]);

        return MediaListCardHydrator::hydrate($enriched[0] ?? $row);
    }

    private function attachCollageMetadata(array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        foreach ($rows as &$row) {
            $kind = (string)($row['list_kind'] ?? '');
            $listId = (int)($row['list_id'] ?? 0);
            $posters = [];
            $hasCustomBanner = false;

            if ($kind === 'collection' && $listId > 0) {
                $clRow = (new QueryBuilder($this->connection))
                    ->table('media_custom_lists')
                    ->select('cover_image_path')
                    ->where('id', '=', $listId)
                    ->first();
                $customCover = $clRow['cover_image_path'] ?? null;
                $hasCustomBanner = is_string($customCover) && trim($customCover) !== '';

                $pRows = (new QueryBuilder($this->connection))
                    ->table('media_custom_list_items', 'mcli')
                    ->select('mi.cover_image')
                    ->join('media_items as mi', 'mi.id', '=', 'mcli.media_item_id')
                    ->where('mcli.list_id', '=', $listId)
                    ->whereNotNull('mi.cover_image')
                    ->where('mi.cover_image', '!=', '')
                    ->orderBy('mcli.position', 'ASC')
                    ->orderBy('mcli.id', 'ASC')
                    ->limit(8)
                    ->get();
                $posters = array_values(array_filter(array_map('strval', array_column($pRows, 'cover_image'))));
            } elseif ($kind === 'tier' && $listId > 0) {
                $tlRow = (new QueryBuilder($this->connection))
                    ->table('media_tier_lists')
                    ->select('cover_image_path', 'tiers_json')
                    ->where('id', '=', $listId)
                    ->first();
                if (is_array($tlRow)) {
                    $customCover = $tlRow['cover_image_path'] ?? null;
                    $hasCustomBanner = is_string($customCover) && trim($customCover) !== '';
                    $tiersData = json_decode((string)($tlRow['tiers_json'] ?? ''), true);
                    $mediaIds = [];
                    if (is_array($tiersData)) {
                        foreach ($tiersData['rows'] ?? $tiersData['tiers'] ?? [] as $tRow) {
                            foreach ($tRow['item_ids'] ?? $tRow['items'] ?? [] as $item) {
                                if (is_numeric($item)) {
                                    $mediaIds[] = (int)$item;
                                } elseif (is_array($item) && isset($item['id']) && is_numeric($item['id'])) {
                                    $mediaIds[] = (int)$item['id'];
                                }
                            }
                        }
                        foreach ($tiersData['pool'] ?? [] as $item) {
                            if (is_numeric($item)) {
                                $mediaIds[] = (int)$item;
                            }
                        }
                    }
                    $mediaIds = array_slice(array_values(array_unique(array_filter($mediaIds))), 0, 8);
                    if ($mediaIds !== []) {
                        $mRows = (new QueryBuilder($this->connection))
                            ->table('media_items')
                            ->select('id', 'cover_image')
                            ->whereIn('id', $mediaIds)
                            ->get();
                        $coverMap = [];
                        foreach ($mRows as $mRow) {
                            if (!empty($mRow['cover_image'])) {
                                $coverMap[(int)$mRow['id']] = (string)$mRow['cover_image'];
                            }
                        }
                        foreach ($mediaIds as $mId) {
                            if (isset($coverMap[$mId])) {
                                $posters[] = $coverMap[$mId];
                            }
                        }
                    }
                }
            }

            $row['preview_posters'] = $posters;
            $row['has_custom_banner'] = $hasCustomBanner;
        }
        unset($row);

        return $rows;
    }

    private function isTierListPluginAvailable(): bool
    {
        $container = \App\Core\Container::getInstance();
        $hasRuntime = $container !== null && (
            $container->has(\Framework\Contracts\Extension\ExtensionFeatureAvailabilityInterface::class)
            || $container->has(\Framework\Contracts\Extension\ExtensionRuntimeInterface::class)
            || $container->has(\Framework\Contracts\Extension\CompiledRuntimeSnapshot::class)
        );
        if ($hasRuntime) {
            return extension_active('tierlist');
        }

        return true;
    }
}

