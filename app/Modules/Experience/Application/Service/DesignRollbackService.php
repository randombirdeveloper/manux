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
        $rows = $this->em->query('forum_design_releases', 'r')
            ->leftJoin('users', 'u.id', '=', 'r.publisher_id', 'u')
            ->select('r.*', 'u.username as publisher_name')
            ->where('r.tenant_id', $tenantId)
            ->where('r.theme', $theme)
            ->orderBy('r.release_version', 'DESC')
            ->limit($limit)
            ->get();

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
        $release = $this->em->query('forum_design_releases')->where('id', $releaseId)->first();

        if (!$release) {
            throw new NotFoundException((string)__('builder.release_not_found'));
        }

        $tenantId = (string)$release['tenant_id'];
        $theme = (string)$release['theme'];
        $manifest = json_decode((string)$release['manifest_json'], true) ?: [];

        $userRoleId = $this->getUserRoleId($userId);
        if ($this->rbac !== null) {
            $hasRootOrAdmin = $this->rbac->roleHasPermission($userRoleId, \App\Domain\Enums\SystemCapability::ROOT)
                || $this->rbac->roleHasPermission($userRoleId, \App\Domain\Enums\SystemCapability::ADMIN_ACCESS);
            if (!$hasRootOrAdmin) {
                if (!$this->rbac->roleHasPermission($userRoleId, \App\Domain\Enums\SystemCapability::MANAGE_THEMES)) {
                    throw new ForbiddenException((string)__('builder.customize_forbidden'));
                }
                if ($includeCategories && !$this->rbac->roleHasPermission($userRoleId, \App\Domain\Enums\SystemCapability::CATEGORY_EDIT)) {
                    throw new ForbiddenException((string)__('builder.category_rollback_forbidden'));
                }
            }
        }

        $documents = [];
        foreach ($manifest as $key => $meta) {
            $parts = explode(':', (string)$key);
            $scope = $parts[0] ?? 'page_type';
            $revId = (int)($meta['revision_id'] ?? 0);

            if ($revId > 0) {
                $rev = $this->em->query('layout_revisions')->select('data_json')->where('id', $revId)->first();
                if ($rev && !empty($rev['data_json'])) {
                    $documents[$scope] = json_decode((string)$rev['data_json'], true);
                }
            }
        }

        $categoryMutations = [];
        if ($includeCategories) {
            $catRow = $this->em->query('category_tree_revisions')
                ->select('snapshot_before_json', 'snapshot_after_json')
                ->where('tenant_id', $tenantId)
                ->where('tree_version', (int)$release['category_tree_version'])
                ->first();
            if ($catRow && !empty($catRow['snapshot_after_json'])) {
                $categoryMutations = json_decode((string)$catRow['snapshot_after_json'], true) ?: [];
            }
        }

        $resMutations = json_decode((string)($release['resource_mutations_json'] ?? '{}'), true) ?: [];

        $state = $this->em->query('forum_design_state')
            ->select('active_release_version')
            ->where('tenant_id', $tenantId)
            ->where('theme', $theme)
            ->first();
        $currentActiveVer = (int)($state['active_release_version'] ?? 1);

        $draft = $this->draftService->getOrCreateDraft($tenantId, $theme, $userId);
        $draftId = (int)$draft['id'];
        $expectedVer = (int)$draft['draft_version'];

        $this->draftService->saveDraft($draftId, $userId, [
            'documents' => $documents,
            'category_mutations' => $categoryMutations,
            'resource_mutations' => $resMutations,
        ], $expectedVer);

        $now = date('Y-m-d H:i:s');
        $this->em->query('forum_design_drafts')
            ->where('id', $draftId)
            ->update([
                'base_release_version' => $currentActiveVer,
                'updated_at' => $now,
            ]);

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

    private function getUserRoleId(int $userId): int
    {
        $user = $this->em->query('users')->select('role_id')->where('id', $userId)->first();
        return (int)($user['role_id'] ?? 0);
    }
}
