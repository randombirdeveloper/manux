<?php

declare(strict_types=1);

namespace App\Modules\Experience\Application\Service;

use App\Auth\RbacEngine;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use RuntimeException;

class DesignRollbackService
{
    private EntityManager $em;
    private DesignDraftService $draftService;
    private ?RbacEngine $rbac;

    public function __construct(
        ?EntityManager $em = null,
        ?DesignDraftService $draftService = null,
        ?RbacEngine $rbac = null
    ) {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityManager::class)
            ? app(EntityManager::class)
            : new EntityManager(new Connection()));
        $this->draftService = $draftService ?? new DesignDraftService($this->em);
        $this->rbac = $rbac ?? (function_exists('app') && app()->has(RbacEngine::class)
            ? app(RbacEngine::class)
            : null);
    }

    public function getReleases(string $tenantId, string $theme, int $limit = 20): array
    {
        $pdo = $this->em->getConnection()->getPdo();
        $stmt = $pdo->prepare('
            SELECT r.*, u.username as publisher_name
            FROM forum_design_releases r
            LEFT JOIN users u ON u.id = r.publisher_id
            WHERE r.tenant_id = ? AND r.theme = ?
            ORDER BY r.release_version DESC
            LIMIT ?
        ');
        $stmt->bindValue(1, $tenantId, \PDO::PARAM_STR);
        $stmt->bindValue(2, $theme, \PDO::PARAM_STR);
        $stmt->bindValue(3, $limit, \PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        $releases = [];
        foreach ($rows as $row) {
            $releases[] = [
                'id' => (int)$row['id'],
                'tenant_id' => (string)$row['tenant_id'],
                'theme' => (string)$row['theme'],
                'release_version' => (int)$row['release_version'],
                'publisher_id' => (int)$row['publisher_id'],
                'publisher_name' => (string)($row['publisher_name'] ?? 'Sistem'),
                'category_tree_version' => (int)$row['category_tree_version'],
                'note' => (string)($row['note'] ?? ''),
                'published_at' => (string)$row['published_at'],
                'manifest' => json_decode((string)$row['manifest_json'], true) ?: [],
            ];
        }

        return $releases;
    }

    public function restoreDraftFromRelease(int $releaseId, int $userId, bool $includeCategories = false): array
    {
        $pdo = $this->em->getConnection()->getPdo();

        $stmt = $pdo->prepare('SELECT * FROM forum_design_releases WHERE id = ? LIMIT 1');
        $stmt->execute([$releaseId]);
        $release = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$release) {
            throw new NotFoundException(function_exists('__') ? (string)__('builder.release_not_found', [], 'Geri yüklenecek yayın bulunamadı.') : 'Geri yüklenecek yayın bulunamadı.');
        }

        $tenantId = (string)$release['tenant_id'];
        $theme = (string)$release['theme'];
        $manifest = json_decode((string)$release['manifest_json'], true) ?: [];

        
        if ($userId !== 1) {
            $session = $_SESSION ?? [];
            $isAdmin = !empty($session['is_admin'])
                || !empty($session['user']['is_admin'])
                || (($session['role'] ?? ($session['user']['role'] ?? '')) === 'admin');
            $userRoleId = $this->getUserRoleId($userId, $pdo);
            if (!$isAdmin && $userRoleId !== 1 && $this->rbac !== null) {
                if (!$this->rbac->roleHasPermission($userRoleId, 'theme.customize')) {
                    throw new ForbiddenException(function_exists('__') ? (string)__('builder.customize_forbidden', [], 'Tasarım düzenleme yetkiniz bulunmamaktadır.') : 'Tasarım düzenleme yetkiniz bulunmamaktadır.');
                }
                if ($includeCategories && !$this->rbac->roleHasPermission($userRoleId, 'category.edit')) {
                    throw new ForbiddenException(function_exists('__') ? (string)__('builder.category_rollback_forbidden', [], 'Kategori hiyerarşisini geri alma yetkiniz bulunmamaktadır.') : 'Kategori hiyerarşisini geri alma yetkiniz bulunmamaktadır.');
                }
            }
        }

        
        $documents = [];
        foreach ($manifest as $key => $meta) {
            $parts = explode(':', (string)$key);
            $scope = $parts[0] ?? 'page_type';
            $revId = (int)($meta['revision_id'] ?? 0);

            if ($revId > 0) {
                $revStmt = $pdo->prepare('SELECT data_json FROM layout_revisions WHERE id = ? LIMIT 1');
                $revStmt->execute([$revId]);
                $dataJson = $revStmt->fetchColumn();
                if ($dataJson) {
                    $documents[$scope] = json_decode((string)$dataJson, true);
                }
            }
        }

        
        $categoryMutations = [];
        if ($includeCategories) {
            $catRevStmt = $pdo->prepare('
                SELECT snapshot_before_json, snapshot_after_json 
                FROM category_tree_revisions 
                WHERE tenant_id = ? AND tree_version = ?
                LIMIT 1
            ');
            $catRevStmt->execute([$tenantId, (int)$release['category_tree_version']]);
            $catRow = $catRevStmt->fetch(\PDO::FETCH_ASSOC);
            if ($catRow && !empty($catRow['snapshot_after_json'])) {
                $categoryMutations = json_decode((string)$catRow['snapshot_after_json'], true) ?: [];
            }
        }

        $resMutations = json_decode((string)($release['resource_mutations_json'] ?? '{}'), true) ?: [];

        $stateStmt = $pdo->prepare('SELECT active_release_version FROM forum_design_state WHERE tenant_id = ? AND theme = ? LIMIT 1');
        $stateStmt->execute([$tenantId, $theme]);
        $currentActiveVer = (int)($stateStmt->fetchColumn() ?: 1);

        $draft = $this->draftService->getOrCreateDraft($tenantId, $theme, $userId);
        $draftId = (int)$draft['id'];
        $expectedVer = (int)$draft['draft_version'];

        $this->draftService->saveDraft($draftId, $userId, [
            'documents' => $documents,
            'category_mutations' => $categoryMutations,
            'resource_mutations' => $resMutations,
        ], $expectedVer);

        
        $now = date('Y-m-d H:i:s');
        $updBase = $pdo->prepare('UPDATE forum_design_drafts SET base_release_version = ?, updated_at = ? WHERE id = ?');
        $updBase->execute([$currentActiveVer, $now, $draftId]);

        $this->invalidateLayoutCache($theme);

        return $this->draftService->getDraftById($draftId, $userId) ?? [];
    }

    private function invalidateLayoutCache(string $theme): void
    {
        if (class_exists(\App\Cache\HybridCacheManager::class) && function_exists('app') && app()->has(\App\Cache\HybridCacheManager::class)) {
            try {
                app(\App\Cache\HybridCacheManager::class)->invalidateTags(['layout', 'layout:' . $theme]);
            } catch (\Throwable $e) {
                error_log('[DesignRollbackService] Layout cache invalidation failed: ' . $e->getMessage());
            }
        }
    }

    private function getUserRoleId(int $userId, \PDO|\App\Database\MemoryPdo $pdo): int
    {
        $stmt = $pdo->prepare('SELECT role_id FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        return (int)($stmt->fetchColumn() ?: 0);
    }
}
