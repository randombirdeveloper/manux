<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Plugins\MediaLibraryPlugin\Application\DTOs\MediaListCardDTO;
use App\Plugins\MediaLibraryPlugin\Application\DTOs\MediaListDiscoveryFilters;
use App\Plugins\MediaLibraryPlugin\Application\DTOs\PaginatedMediaLists;
use App\Plugins\MediaLibraryPlugin\Application\Services\MediaPolicyService;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaListDiscoveryRepositoryInterface;
use PDO;

class PdoMediaListDiscoveryRepository implements MediaListDiscoveryRepositoryInterface
{
    private PDO|MemoryPdo $pdo;
    private MediaPolicyService $policyService;

    public function __construct(
        ?Connection $connection = null,
        PDO|MemoryPdo|null $pdo = null,
        ?MediaPolicyService $policyService = null
    ) {
        if ($pdo !== null) {
            $this->pdo = $pdo;
        } elseif ($connection !== null) {
            $this->pdo = $connection->getPdo();
        } else {
            $this->pdo = (new Connection())->getPdo();
        }

        $this->policyService = $policyService ?? new MediaPolicyService();
    }

    public function paginate(
        MediaListDiscoveryFilters $filters,
        int $viewerUserId,
        ?int $viewerRoleId,
        string $tenantId = 'default'
    ): PaginatedMediaLists {
        return $this->queryLists($filters, $viewerUserId, null, $tenantId);
    }

    public function getUserLists(
        int $ownerUserId,
        MediaListDiscoveryFilters $filters,
        int $viewerUserId,
        ?int $viewerRoleId,
        string $tenantId = 'default'
    ): PaginatedMediaLists {
        return $this->queryLists($filters, $viewerUserId, $ownerUserId, $tenantId);
    }

    private function queryLists(
        MediaListDiscoveryFilters $filters,
        int $viewerUserId,
        ?int $ownerUserId,
        string $tenantId
    ): PaginatedMediaLists {
        $tierListsAvailable = $this->isTierListPluginAvailable();

        if ($filters->getKind() === 'tier' && !$tierListsAvailable) {
            return new PaginatedMediaLists(
                [],
                0,
                $filters->getPage(),
                $filters->getPerPage(),
                1,
                $filters,
                ['tier_lists' => false]
            );
        }

        [$whereSql, $params] = MediaListDiscoveryQueryBuilder::buildWhere(
            $filters,
            $viewerUserId,
            $ownerUserId,
            $tenantId,
            $tierListsAvailable
        );

        $fromSql = "
            FROM media_list_discovery_index idx
            JOIN users u ON u.id = idx.owner_user_id
            LEFT JOIN user_privacy_settings ups ON ups.user_id = idx.owner_user_id
        ";

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) {$fromSql} WHERE {$whereSql}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $page = $filters->getPage();
        $perPage = $filters->getPerPage();
        $lastPage = max(1, (int)ceil($total / $perPage));
        if ($page > $lastPage) {
            $page = $lastPage;
        }
        $offset = ($page - 1) * $perPage;

        $sortSql = MediaListDiscoveryQueryBuilder::buildSort($filters->getSort());

        $joinLikeParams = $params;
        $joinLikeSql = '';
        if ($viewerUserId > 0) {
            $joinLikeSql = 'LEFT JOIN media_list_likes mll ON (mll.tenant_id = idx.tenant_id AND mll.list_kind = idx.list_kind AND mll.list_id = idx.list_id AND mll.user_id = :like_viewer_id)';
            $joinLikeParams['like_viewer_id'] = $viewerUserId;
            $selectLike = '(CASE WHEN mll.id IS NOT NULL THEN 1 ELSE 0 END) AS is_liked_by_viewer';
        } else {
            $selectLike = '0 AS is_liked_by_viewer';
        }

        $itemsQuery = "
            SELECT idx.*, u.username, u.avatar AS user_avatar, {$selectLike}
            {$fromSql}
            {$joinLikeSql}
            WHERE {$whereSql}
            ORDER BY {$sortSql}
            LIMIT {$perPage} OFFSET {$offset}
        ";

        $stmt = $this->pdo->prepare($itemsQuery);
        $stmt->execute($joinLikeParams);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $cards = [];
        foreach ($rows as $row) {
            $cards[] = MediaListCardHydrator::hydrate($row);
        }

        return new PaginatedMediaLists(
            $cards,
            $total,
            $page,
            $perPage,
            $lastPage,
            $filters,
            ['tier_lists' => $tierListsAvailable]
        );
    }

    public function findCard(
        string $kind,
        int $id,
        int $viewerUserId,
        ?int $viewerRoleId,
        string $tenantId = 'default'
    ): ?MediaListCardDTO {
        $joinLikeSql = '';
        $params = [
            'tenant_id' => $tenantId,
            'kind' => $kind,
            'id' => $id,
        ];

        if ($viewerUserId > 0) {
            $joinLikeSql = 'LEFT JOIN media_list_likes mll ON (mll.tenant_id = idx.tenant_id AND mll.list_kind = idx.list_kind AND mll.list_id = idx.list_id AND mll.user_id = :like_viewer_id)';
            $params['like_viewer_id'] = $viewerUserId;
            $selectLike = '(CASE WHEN mll.id IS NOT NULL THEN 1 ELSE 0 END) AS is_liked_by_viewer';
        } else {
            $selectLike = '0 AS is_liked_by_viewer';
        }

        $sql = "
            SELECT idx.*, u.username, u.avatar AS user_avatar, {$selectLike}
            FROM media_list_discovery_index idx
            JOIN users u ON u.id = idx.owner_user_id
            {$joinLikeSql}
            WHERE idx.tenant_id = :tenant_id AND idx.list_kind = :kind AND idx.list_id = :id
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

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
            $friendStmt = $this->pdo->prepare("
                SELECT 1 FROM user_friendships uf
                WHERE ((uf.requester_id = :viewer_id_1 AND uf.addressee_id = :owner_id_1)
                   OR (uf.requester_id = :owner_id_2 AND uf.addressee_id = :viewer_id_2))
                  AND (uf.status = 1 OR uf.status = 'accepted')
                LIMIT 1
            ");
            $friendStmt->execute([
                'viewer_id_1' => $viewerUserId,
                'owner_id_1' => $ownerId,
                'owner_id_2' => $ownerId,
                'viewer_id_2' => $viewerUserId,
            ]);
            if (!$friendStmt->fetchColumn()) {
                return null;
            }
        }

        return MediaListCardHydrator::hydrate($row);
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
