<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Application\Service;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Query\QueryBuilder;
use InvalidArgumentException;
use Throwable;

final class NodePermissionAnalyzerService
{
    public const STATE_ALLOW = 'allow';
    public const STATE_INHERIT = 'inherit';
    public const STATE_NEVER = 'never';
    public const QUOTA_UNLIMITED = -1;

    private const VALID_STATES = [
        self::STATE_ALLOW,
        self::STATE_INHERIT,
        self::STATE_NEVER,
    ];

    private array $rolePermissions = [];
    private array $nodePermissions = [];
    private array $roleQuotas = [];
    private array $nodeQuotas = [];
    private array $roleInheritance = [];

    public function __construct(
        private readonly ?EntityStoreInterface $entityStore = null
    ) {
    }

    public function setRoleInheritance(string $childRole, array $parentRoles): void
    {
        $this->roleInheritance[$this->normalizeKey($childRole)] = array_map(
            fn (string $r): string => $this->normalizeKey($r),
            $parentRoles
        );
    }

    public function setRolePermission(string $role, string $permission, string $state): void
    {
        $this->rolePermissions[$this->normalizeKey($role)][$this->normalizeKey($permission)] = $this->validateState($state);
    }

    public function setNodePermission(int $categoryId, string $role, string $permission, string $state): void
    {
        $this->nodePermissions[$categoryId][$this->normalizeKey($role)][$this->normalizeKey($permission)] = $this->validateState($state);
    }

    public function setRoleQuota(string $role, string $permission, int $limit): void
    {
        $this->roleQuotas[$this->normalizeKey($role)][$this->normalizeKey($permission)] = $limit < 0 ? self::QUOTA_UNLIMITED : $limit;
    }

    public function setNodeQuota(int $categoryId, string $role, string $permission, int $limit): void
    {
        $this->nodeQuotas[$categoryId][$this->normalizeKey($role)][$this->normalizeKey($permission)] = $limit < 0 ? self::QUOTA_UNLIMITED : $limit;
    }

    public function persistNodeRule(
        int $categoryId,
        string $role,
        string $permission,
        string $state = self::STATE_INHERIT,
        ?int $quotaValue = null,
        string $tenantId = 'default'
    ): void {
        if ($categoryId > 0) {
            $this->setNodePermission($categoryId, $role, $permission, $state);
            if ($quotaValue !== null) {
                $this->setNodeQuota($categoryId, $role, $permission, $quotaValue);
            }
        } else {
            $this->setRolePermission($role, $permission, $state);
            if ($quotaValue !== null) {
                $this->setRoleQuota($role, $permission, $quotaValue);
            }
        }
        if ($this->entityStore === null) {
            return;
        }
        try {
            $writeQb = $this->entityStore->query('node_permissions');
            if ($writeQb instanceof QueryBuilder) {
                $writeQb->insert([
                    'category_id' => $categoryId,
                    'role_key' => $this->normalizeKey($role),
                    'permission_slug' => $this->normalizeKey($permission),
                    'state' => $this->validateState($state),
                    'quota_value' => $quotaValue,
                    'tenant_id' => $tenantId,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
        } catch (Throwable $e) {
            error_log($e->getMessage());
        }
    }

    public function loadPersistedRules(string $tenantId = 'default'): int
    {
        if ($this->entityStore === null) {
            return 0;
        }
        try {
            $rows = $this->entityStore->query('node_permissions')
                ->where('tenant_id', $tenantId)->get();
            $loaded = 0;
            foreach ($rows as $row) {
                $d = is_object($row) ? get_object_vars($row) : $row;
                $catId = (int)($d['category_id'] ?? 0);
                $role = (string)($d['role_key'] ?? '');
                $perm = (string)($d['permission_slug'] ?? '');
                $state = (string)($d['state'] ?? self::STATE_INHERIT);
                $quota = isset($d['quota_value']) && is_numeric($d['quota_value']) ? (int)$d['quota_value'] : null;
                if ($role === '' || $perm === '') {
                    continue;
                }
                if ($catId > 0) {
                    $this->setNodePermission($catId, $role, $perm, $state);
                    if ($quota !== null) {
                        $this->setNodeQuota($catId, $role, $perm, $quota);
                    }
                } else {
                    $this->setRolePermission($role, $perm, $state);
                    if ($quota !== null) {
                        $this->setRoleQuota($role, $perm, $quota);
                    }
                }
                $loaded++;
            }
            return $loaded;
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return 0;
        }
    }

    public function check(array|string $userRoles, string $permission, ?int $categoryId = null): bool
    {
        return (bool)$this->analyze($userRoles, $permission, $categoryId)['allowed'];
    }

    public function resolveQuota(array|string $userRoles, string $permission, ?int $categoryId = null): int
    {
        $rolesList = is_array($userRoles) ? $userRoles : [$userRoles];
        $expandedRoles = $this->expandRolesWithInheritance($rolesList);
        $normPerm = $this->normalizeKey($permission);

        foreach ($expandedRoles as $role) {
            if (($this->rolePermissions[$role][$normPerm] ?? null) === self::STATE_NEVER) {
                return 0;
            }
            if ($categoryId !== null && $categoryId > 0 && ($this->nodePermissions[$categoryId][$role][$normPerm] ?? null) === self::STATE_NEVER) {
                return 0;
            }
        }

        $maxQuota = 0;
        foreach ($expandedRoles as $role) {
            $globalQuota = $this->roleQuotas[$role][$normPerm] ?? null;
            if ($globalQuota === self::QUOTA_UNLIMITED) {
                return self::QUOTA_UNLIMITED;
            }
            if ($globalQuota !== null && $globalQuota > $maxQuota) {
                $maxQuota = $globalQuota;
            }

            if ($categoryId !== null && $categoryId > 0) {
                $nodeQuota = $this->nodeQuotas[$categoryId][$role][$normPerm] ?? null;
                if ($nodeQuota === self::QUOTA_UNLIMITED) {
                    return self::QUOTA_UNLIMITED;
                }
                if ($nodeQuota !== null && $nodeQuota > $maxQuota) {
                    $maxQuota = $nodeQuota;
                }
            }
        }

        return $maxQuota;
    }

    public function getRegisteredPermissions(): array
    {
        $perms = [];
        foreach ([$this->rolePermissions, $this->roleQuotas] as $group) {
            foreach ($group as $map) {
                foreach (array_keys($map) as $p) {
                    $perms[$p] = $p;
                }
            }
        }
        foreach ($this->nodePermissions as $roleMap) {
            foreach ($roleMap as $map) {
                foreach (array_keys($map) as $p) {
                    $perms[$p] = $p;
                }
            }
        }
        return array_values($perms);
    }

    public function getRegisteredCategoryIds(): array
    {
        $ids = array_unique(array_merge(array_keys($this->nodePermissions), array_keys($this->nodeQuotas)));
        sort($ids);
        return array_values(array_map('intval', $ids));
    }

    public function analyze(array|string $userRoles, string $permission, ?int $categoryId = null): array
    {
        $rolesList = is_array($userRoles) ? $userRoles : [$userRoles];
        $expandedRoles = $this->expandRolesWithInheritance($rolesList);
        $normPerm = $this->normalizeKey($permission);
        $steps = [];
        $hasNever = false;
        $hasGlobalAllow = false;
        $hasNodeAllow = false;

        foreach ($expandedRoles as $role) {
            $globalState = $this->rolePermissions[$role][$normPerm] ?? self::STATE_INHERIT;
            $steps[] = ['scope' => 'global_role', 'role' => $role, 'category_id' => null, 'state' => $globalState];
            if ($globalState === self::STATE_NEVER) {
                $hasNever = true;
            } elseif ($globalState === self::STATE_ALLOW) {
                $hasGlobalAllow = true;
            }
        }

        if ($categoryId !== null && $categoryId > 0) {
            foreach ($expandedRoles as $role) {
                $nodeState = $this->nodePermissions[$categoryId][$role][$normPerm] ?? self::STATE_INHERIT;
                $steps[] = ['scope' => 'category_node', 'role' => $role, 'category_id' => $categoryId, 'state' => $nodeState];
                if ($nodeState === self::STATE_NEVER) {
                    $hasNever = true;
                } elseif ($nodeState === self::STATE_ALLOW) {
                    $hasNodeAllow = true;
                }
            }
        }

        if ($hasNever) {
            [$finalState, $allowed, $reason] = [self::STATE_NEVER, false, 'Blocked by an explicit NEVER rule which overrides all ALLOW rules.'];
        } elseif ($hasNodeAllow) {
            [$finalState, $allowed, $reason] = [self::STATE_ALLOW, true, 'Granted by category node ALLOW rule.'];
        } elseif ($hasGlobalAllow) {
            [$finalState, $allowed, $reason] = [self::STATE_ALLOW, true, 'Granted by global role ALLOW rule (category inherited).'];
        } else {
            [$finalState, $allowed, $reason] = [self::STATE_INHERIT, false, 'Denied because no role or node granted ALLOW.'];
        }

        return [
            'allowed' => $allowed,
            'final_state' => $finalState,
            'permission' => $normPerm,
            'category_id' => $categoryId,
            'evaluated_roles' => $expandedRoles,
            'quota' => $this->resolveQuota($userRoles, $permission, $categoryId),
            'reason' => $reason,
            'steps' => $steps,
        ];
    }

    private function expandRolesWithInheritance(array $roles): array
    {
        $visited = [];
        $queue = array_map(fn ($r): string => $this->normalizeKey((string)$r), $roles);
        while (!empty($queue)) {
            $current = array_shift($queue);
            if ($current === '' || in_array($current, $visited, true)) {
                continue;
            }
            $visited[] = $current;
            foreach ($this->roleInheritance[$current] ?? [] as $parent) {
                if (!in_array($parent, $visited, true)) {
                    $queue[] = $parent;
                }
            }
        }
        return $visited;
    }

    private function validateState(string $state): string
    {
        $clean = strtolower(trim($state));
        if (!in_array($clean, self::VALID_STATES, true)) {
            throw new InvalidArgumentException("Invalid permission state: {$state}");
        }
        return $clean;
    }

    private function normalizeKey(string $key): string
    {
        return strtolower(trim($key));
    }
}
