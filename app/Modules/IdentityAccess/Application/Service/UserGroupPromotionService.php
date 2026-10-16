<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Application\Service;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Query\QueryBuilder;
use App\Domain\Entities\User;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Security\AuditLoggerInterface;
use Throwable;

final class UserGroupPromotionService
{
    public const MODE_PRIMARY = 'primary';
    public const MODE_SECONDARY = 'secondary';

    private array $rules = [];

    public function __construct(
        private readonly ?UserRepositoryInterface $users = null,
        private readonly ?AuditLoggerInterface $audit = null,
        private readonly ?EntityStoreInterface $entityStore = null
    ) {
    }

    public function registerRule(
        string $ruleId,
        array $criteria,
        int $targetRoleId,
        ?string $targetRoleName = null,
        int $priority = 10,
        bool $enabled = true,
        string $promotionMode = self::MODE_PRIMARY
    ): void {
        $mode = strtolower(trim($promotionMode)) === self::MODE_SECONDARY
            ? self::MODE_SECONDARY
            : self::MODE_PRIMARY;

        $this->rules[$ruleId] = [
            'id' => $ruleId,
            'criteria' => $criteria,
            'target_role_id' => $targetRoleId,
            'target_role_name' => $targetRoleName,
            'priority' => $priority,
            'enabled' => $enabled,
            'promotion_mode' => $mode,
        ];
    }

    public function registerSecondaryRule(
        string $ruleId,
        array $criteria,
        int $targetRoleId,
        ?string $targetRoleName = null,
        int $priority = 10,
        bool $enabled = true
    ): void {
        $this->registerRule($ruleId, $criteria, $targetRoleId, $targetRoleName, $priority, $enabled, self::MODE_SECONDARY);
    }

    public function persistRule(
        string $ruleId,
        string $title,
        array $criteria,
        int $targetRoleId,
        string $promotionMode = self::MODE_SECONDARY,
        ?string $targetRoleName = null,
        int $priority = 10,
        bool $enabled = true,
        string $tenantId = 'default'
    ): void {
        $this->registerRule($ruleId, $criteria, $targetRoleId, $targetRoleName, $priority, $enabled, $promotionMode);

        if ($this->entityStore === null) {
            return;
        }

        try {
            $writeQb = $this->entityStore->query('user_group_promotions');
            if (!$writeQb instanceof QueryBuilder) {
                return;
            }
            $writeQb->insert([
                'rule_key' => $ruleId,
                'title' => $title,
                'target_role_id' => $targetRoleId,
                'target_role_name' => $targetRoleName,
                'promotion_mode' => $this->rules[$ruleId]['promotion_mode'],
                'criteria_json' => json_encode($criteria, JSON_UNESCAPED_UNICODE) ?: '{}',
                'priority' => $priority,
                'is_active' => $enabled ? 1 : 0,
                'tenant_id' => $tenantId,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (Throwable $e) {
            error_log($e->getMessage());
        }
    }

    public function evaluateAndPromote(User $user, int $warningPoints = 0, ?int $nowTimestamp = null): array
    {
        if (!$user->is_active || $user->deleted_at !== null) {
            return [];
        }

        $rules = array_values($this->rules);
        usort($rules, static fn (array $a, array $b): int => ((int)$a['priority']) <=> ((int)$b['priority']));

        $appliedPromotions = [];
        $now = $nowTimestamp ?? time();

        foreach ($rules as $rule) {
            if (empty($rule['enabled'])) {
                continue;
            }

            $targetRoleId = (int)$rule['target_role_id'];
            $mode = (string)($rule['promotion_mode'] ?? self::MODE_PRIMARY);
            $matches = $this->matchesCriteria($user, (array)$rule['criteria'], $warningPoints, $now);

            if ($mode === self::MODE_SECONDARY) {
                if ($matches) {
                    if ($user->addSecondaryRoleId($targetRoleId)) {
                        $user->updated_at = date('Y-m-d H:i:s', $now);
                        $this->users?->save($user);
                        $this->syncUserSecondaryRoleRow((int)($user->id ?? 0), $targetRoleId, true);

                        $record = [
                            'rule_id' => (string)$rule['id'],
                            'promotion_mode' => self::MODE_SECONDARY,
                            'action' => 'promoted_secondary',
                            'previous_role_id' => $user->role_id,
                            'new_role_id' => $targetRoleId,
                            'secondary_role_ids' => $user->getSecondaryRoleIds(),
                        ];
                        $appliedPromotions[] = $record;
                        $this->audit?->log('identity.user_secondary_group_promoted', (int)($user->id ?? 0), $record);
                    }
                } elseif ($user->removeSecondaryRoleId($targetRoleId)) {
                    $user->updated_at = date('Y-m-d H:i:s', $now);
                    $this->users?->save($user);
                    $this->syncUserSecondaryRoleRow((int)($user->id ?? 0), $targetRoleId, false);

                    $record = [
                        'rule_id' => (string)$rule['id'],
                        'promotion_mode' => self::MODE_SECONDARY,
                        'action' => 'demoted_secondary',
                        'removed_role_id' => $targetRoleId,
                        'secondary_role_ids' => $user->getSecondaryRoleIds(),
                    ];
                    $appliedPromotions[] = $record;
                    $this->audit?->log('identity.user_secondary_group_demoted', (int)($user->id ?? 0), $record);
                }
                continue;
            }

            if ($user->role_id === $targetRoleId || !$matches) {
                continue;
            }

            $previousRoleId = $user->role_id;
            $user->role_id = $targetRoleId;
            if (!empty($rule['target_role_name'])) {
                $user->role = (string)$rule['target_role_name'];
            }
            $user->updated_at = date('Y-m-d H:i:s', $now);

            $this->users?->save($user);

            $promotionRecord = [
                'rule_id' => (string)$rule['id'],
                'promotion_mode' => self::MODE_PRIMARY,
                'previous_role_id' => $previousRoleId,
                'new_role_id' => $targetRoleId,
                'new_role_name' => $user->role,
            ];
            $appliedPromotions[] = $promotionRecord;

            $this->audit?->log('identity.user_group_promoted', (int)($user->id ?? 0), $promotionRecord);
        }

        return $appliedPromotions;
    }

    public function matchesCriteria(User $user, array $criteria, int $warningPoints = 0, ?int $nowTimestamp = null): bool
    {
        $now = $nowTimestamp ?? time();

        if (isset($criteria['min_posts'])) {
            $postCount = (int)($user->post_count ?? 0);
            if ($postCount < (int)$criteria['min_posts']) {
                return false;
            }
        }

        if (isset($criteria['min_reputation'])) {
            if ($user->reputation < (int)$criteria['min_reputation']) {
                return false;
            }
        }

        if (isset($criteria['max_warning_points'])) {
            if ($warningPoints > (int)$criteria['max_warning_points']) {
                return false;
            }
        }

        if (!empty($criteria['require_email_verified']) && !$user->isEmailVerified()) {
            return false;
        }

        if (isset($criteria['min_days_registered'])) {
            $createdTs = $user->created_at !== '' ? strtotime($user->created_at) : false;
            if ($createdTs === false) {
                return false;
            }
            $daysRegistered = (int)floor(max(0, $now - $createdTs) / 86400);
            if ($daysRegistered < (int)$criteria['min_days_registered']) {
                return false;
            }
        }

        if (!empty($criteria['current_role_in']) && is_array($criteria['current_role_in'])) {
            $allowedRoles = array_map('intval', $criteria['current_role_in']);
            if (!in_array($user->role_id, $allowedRoles, true)) {
                return false;
            }
        }

        if (!empty($criteria['exclude_role_in']) && is_array($criteria['exclude_role_in'])) {
            $excludedRoles = array_map('intval', $criteria['exclude_role_in']);
            $effectiveRoles = $user->getEffectiveRoleIds();
            if (!empty(array_intersect($effectiveRoles, $excludedRoles))) {
                return false;
            }
        }

        return true;
    }

    private function syncUserSecondaryRoleRow(int $userId, int $roleId, bool $attach, string $tenantId = 'default'): void
    {
        if ($userId <= 0 || $roleId <= 0 || $this->entityStore === null) {
            return;
        }

        try {
            $qb = $this->entityStore->query('user_secondary_roles');
            if (!$qb instanceof QueryBuilder) {
                return;
            }

            if ($attach) {
                $qb->insert([
                    'user_id' => $userId,
                    'role_id' => $roleId,
                    'tenant_id' => $tenantId,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            } else {
                $qb->where('user_id', $userId)
                    ->where('role_id', $roleId)
                    ->where('tenant_id', $tenantId)
                    ->delete();
            }
        } catch (Throwable $e) {
            error_log($e->getMessage());
        }
    }
}
