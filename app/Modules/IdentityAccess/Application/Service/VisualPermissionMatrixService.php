<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Application\Service;

use App\Domain\Entities\User;

final class VisualPermissionMatrixService
{
    public function __construct(
        private readonly NodePermissionAnalyzerService $analyzer,
        private readonly ?PermissionCombinationService $combinations = null
    ) {
    }

    public function buildMatrix(
        string $roleKey,
        array $permissionCatalog,
        ?int $categoryId = null
    ): array {
        $rows = [];
        foreach ($permissionCatalog as $permSlug => $meta) {
            $slug = is_int($permSlug) ? (string)$meta : (string)$permSlug;
            $label = is_array($meta) ? (string)($meta['label'] ?? $slug) : $slug;
            $group = is_array($meta) ? (string)($meta['group'] ?? 'general') : 'general';
            $isQuota = is_array($meta) && !empty($meta['is_quota']);

            $report = $this->analyzer->analyze([$roleKey], $slug, $categoryId);
            $rows[$slug] = [
                'permission' => $slug,
                'label' => $label,
                'group' => $group,
                'is_quota' => $isQuota,
                'effective_state' => $report['final_state'],
                'allowed' => $report['allowed'],
                'quota' => $report['quota'],
            ];
        }

        return $rows;
    }

    public function applyMatrixUpdate(
        string $roleKey,
        array $submittedStates,
        array $submittedQuotas = [],
        ?int $categoryId = null,
        string $tenantId = 'default'
    ): int {
        $updatedCount = 0;
        $targetCat = $categoryId !== null && $categoryId > 0 ? $categoryId : 0;

        foreach ($submittedStates as $permSlug => $state) {
            if (!is_string($permSlug) || !is_string($state)) {
                continue;
            }
            $quota = isset($submittedQuotas[$permSlug]) && is_numeric($submittedQuotas[$permSlug])
                ? (int)$submittedQuotas[$permSlug]
                : null;

            $this->analyzer->persistNodeRule($targetCat, $roleKey, $permSlug, $state, $quota, $tenantId);
            $updatedCount++;
        }

        foreach ($submittedQuotas as $permSlug => $rawQuota) {
            if (isset($submittedStates[$permSlug]) || !is_string($permSlug) || !is_numeric($rawQuota)) {
                continue;
            }
            $this->analyzer->persistNodeRule(
                $targetCat,
                $roleKey,
                $permSlug,
                NodePermissionAnalyzerService::STATE_ALLOW,
                (int)$rawQuota,
                $tenantId
            );
            $updatedCount++;
        }

        $this->combinations?->invalidateAll($tenantId);

        return $updatedCount;
    }

    public function analyzeUserPermission(
        User $user,
        string $permission,
        ?int $categoryId = null
    ): array {
        $roleKeys = array_map('strval', $user->getEffectiveRoleIds());
        $report = $this->analyzer->analyze($roleKeys, $permission, $categoryId);
        $report['user_id'] = $user->id;
        $report['username'] = $user->username;
        $report['primary_role_id'] = $user->role_id;
        $report['secondary_role_ids'] = $user->getSecondaryRoleIds();

        return $report;
    }

    public function loadPersistedRules(string $tenantId = 'default'): int
    {
        return $this->analyzer->loadPersistedRules($tenantId);
    }

    public function simulateUserPermissions(
        User $user,
        array $permissions,
        ?int $categoryId = null
    ): array {
        $results = [];
        foreach ($permissions as $perm) {
            $slug = is_string($perm) ? $perm : (string)($perm['slug'] ?? '');
            if ($slug === '') {
                continue;
            }
            $results[$slug] = $this->analyzeUserPermission($user, $slug, $categoryId);
        }

        return [
            'user_id' => $user->id,
            'username' => $user->username,
            'category_id' => $categoryId,
            'effective_roles' => $user->getEffectiveRoleIds(),
            'permissions' => $results,
        ];
    }

    public function renderMatrixHtml(
        string $roleKey,
        array $permissionCatalog,
        ?int $categoryId = null
    ): string {
        $matrix = $this->buildMatrix($roleKey, $permissionCatalog, $categoryId);
        return \App\View\UI\MatrixRenderer::renderPermissionMatrix($roleKey, $matrix, $categoryId);
    }
}
