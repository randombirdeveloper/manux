<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Application\Service;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Query\QueryBuilder;
use App\Domain\Entities\User;
use Throwable;

final class PermissionCombinationService
{
    private array $compiledCache = [];

    public function __construct(
        private readonly NodePermissionAnalyzerService $analyzer,
        private readonly ?EntityStoreInterface $entityStore = null
    ) {
    }

    public function resolveRoleKeys(User|array $subject): array
    {
        $raw = $subject instanceof User ? $subject->getEffectiveRoleIds() : $subject;
        $keys = [];
        foreach ($raw as $item) {
            $clean = strtolower(trim((string)$item));
            if ($clean !== '') {
                $keys[$clean] = $clean;
            }
        }
        ksort($keys);
        return array_values($keys);
    }

    public function buildCombinationHash(User|array $subject): string
    {
        $keys = $this->resolveRoleKeys($subject);
        return 'roles:' . implode(',', $keys);
    }

    public function compileCombination(User|array $subject, string $tenantId = 'default'): array
    {
        $roleKeys = $this->resolveRoleKeys($subject);
        $hash = 'roles:' . implode(',', $keys = $roleKeys);

        if (isset($this->compiledCache[$tenantId][$hash])) {
            return $this->compiledCache[$tenantId][$hash];
        }

        if ($this->entityStore !== null) {
            try {
                $existing = $this->entityStore->query('permission_combinations')
                    ->select('compiled_matrix_json')
                    ->where('combination_hash', $hash)
                    ->where('tenant_id', $tenantId)
                    ->first();

                if ($existing !== null && !empty($existing['compiled_matrix_json'])) {
                    $decoded = json_decode((string)$existing['compiled_matrix_json'], true);
                    if (is_array($decoded)) {
                        $this->compiledCache[$tenantId][$hash] = $decoded;
                        return $decoded;
                    }
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }

        $permissions = $this->analyzer->getRegisteredPermissions();
        $categoryIds = $this->analyzer->getRegisteredCategoryIds();

        $matrix = [
            'hash' => $hash,
            'roles' => $keys,
            'global' => [
                'permissions' => [],
                'quotas' => [],
            ],
            'categories' => [],
        ];

        foreach ($permissions as $perm) {
            $matrix['global']['permissions'][$perm] = $this->analyzer->check($keys, $perm, null);
            $matrix['global']['quotas'][$perm] = $this->analyzer->resolveQuota($keys, $perm, null);
        }

        foreach ($categoryIds as $catId) {
            $matrix['categories'][$catId] = [
                'permissions' => [],
                'quotas' => [],
            ];
            foreach ($permissions as $perm) {
                $matrix['categories'][$catId]['permissions'][$perm] = $this->analyzer->check($keys, $perm, $catId);
                $matrix['categories'][$catId]['quotas'][$perm] = $this->analyzer->resolveQuota($keys, $perm, $catId);
            }
        }

        $this->compiledCache[$tenantId][$hash] = $matrix;

        if ($this->entityStore !== null) {
            try {
                $writeQb = $this->entityStore->query('permission_combinations');
                if ($writeQb instanceof QueryBuilder) {
                    $writeQb->insert([
                        'combination_hash' => $hash,
                        'role_ids_json' => json_encode($keys, JSON_UNESCAPED_UNICODE) ?: '[]',
                        'compiled_matrix_json' => json_encode($matrix, JSON_UNESCAPED_UNICODE) ?: '{}',
                        'tenant_id' => $tenantId,
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }

        return $matrix;
    }

    public function hasPermission(
        User|array $subject,
        string $permission,
        ?int $categoryId = null,
        string $tenantId = 'default'
    ): bool {
        $normPerm = strtolower(trim($permission));
        $matrix = $this->compileCombination($subject, $tenantId);

        if ($categoryId !== null && $categoryId > 0 && isset($matrix['categories'][$categoryId]['permissions'][$normPerm])) {
            return (bool)$matrix['categories'][$categoryId]['permissions'][$normPerm];
        }

        if (isset($matrix['global']['permissions'][$normPerm])) {
            return (bool)$matrix['global']['permissions'][$normPerm];
        }

        return $this->analyzer->check($this->resolveRoleKeys($subject), $normPerm, $categoryId);
    }

    public function getQuota(
        User|array $subject,
        string $permission,
        ?int $categoryId = null,
        string $tenantId = 'default'
    ): int {
        $normPerm = strtolower(trim($permission));
        $matrix = $this->compileCombination($subject, $tenantId);

        if ($categoryId !== null && $categoryId > 0 && isset($matrix['categories'][$categoryId]['quotas'][$normPerm])) {
            return (int)$matrix['categories'][$categoryId]['quotas'][$normPerm];
        }

        if (isset($matrix['global']['quotas'][$normPerm])) {
            return (int)$matrix['global']['quotas'][$normPerm];
        }

        return $this->analyzer->resolveQuota($this->resolveRoleKeys($subject), $normPerm, $categoryId);
    }

    public function invalidateAll(string $tenantId = 'default'): void
    {
        unset($this->compiledCache[$tenantId]);

        if ($this->entityStore === null) {
            return;
        }

        try {
            $delQb = $this->entityStore->query('permission_combinations');
            if ($delQb instanceof QueryBuilder) {
                $delQb->where('tenant_id', $tenantId)->delete();
            }
        } catch (Throwable $e) {
            error_log($e->getMessage());
        }
    }
}
