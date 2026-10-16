<?php

declare(strict_types=1);

namespace App\Modules\Moderation\Application\Service;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\User;
use App\Domain\Enums\UserStatus;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Security\AuditLoggerInterface;
use InvalidArgumentException;
use Throwable;

final class GraduatedWarningActionService
{
    public const ACTION_ADD_SECONDARY_ROLE = 'add_secondary_role';
    public const ACTION_MODERATE_POSTS = 'moderate_posts';
    public const ACTION_TEMP_SUSPEND = 'temp_suspend';
    public const ACTION_PERMANENT_BAN = 'permanent_ban';

    public const VALID_ACTIONS = [
        self::ACTION_ADD_SECONDARY_ROLE,
        self::ACTION_MODERATE_POSTS,
        self::ACTION_TEMP_SUSPEND,
        self::ACTION_PERMANENT_BAN,
    ];

    private array $thresholds = [];

    public function __construct(
        private readonly ?UserRepositoryInterface $users = null,
        private readonly ?AuditLoggerInterface $audit = null,
        private readonly ?EntityStoreInterface $entityStore = null
    ) {
    }

    public function registerThreshold(
        int $pointsThreshold,
        string $actionType,
        ?int $targetRoleId = null,
        ?int $durationDays = null,
        string $tenantId = 'default'
    ): void {
        if ($pointsThreshold <= 0) {
            throw new InvalidArgumentException('Warning points threshold must be positive.');
        }

        $normAction = strtolower(trim($actionType));
        if (!in_array($normAction, self::VALID_ACTIONS, true)) {
            throw new InvalidArgumentException("Invalid warning action type: {$actionType}");
        }

        $rule = [
            'points_threshold' => $pointsThreshold,
            'action_type' => $normAction,
            'target_role_id' => $targetRoleId,
            'duration_days' => $durationDays,
        ];
        $this->thresholds[] = $rule;

        usort($this->thresholds, static fn (array $a, array $b): int => ((int)$a['points_threshold']) <=> ((int)$b['points_threshold']));

        if ($this->entityStore !== null) {
            try {
                $writeQb = $this->entityStore->query('warning_actions');
                if ($writeQb instanceof \App\Database\Query\QueryBuilder) {
                    $writeQb->insert([
                        'points_threshold' => $pointsThreshold,
                        'action_type' => $normAction,
                        'target_role_id' => $targetRoleId,
                        'duration_days' => $durationDays,
                        'tenant_id' => $tenantId,
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }
    }

    public function loadThresholds(string $tenantId = 'default'): array
    {
        if (empty($this->thresholds) && $this->entityStore !== null) {
            try {
                $rows = $this->entityStore->query('warning_actions')
                    ->where('tenant_id', $tenantId)->orderBy('points_threshold', 'ASC')->get();
                foreach ($rows as $row) {
                    $d = is_object($row) ? get_object_vars($row) : $row;
                    $this->thresholds[] = [
                        'points_threshold' => (int)($d['points_threshold'] ?? 0),
                        'action_type' => (string)($d['action_type'] ?? self::ACTION_MODERATE_POSTS),
                        'target_role_id' => isset($d['target_role_id']) && is_numeric($d['target_role_id']) ? (int)$d['target_role_id'] : null,
                        'duration_days' => isset($d['duration_days']) && is_numeric($d['duration_days']) ? (int)$d['duration_days'] : null,
                    ];
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }
        return $this->thresholds;
    }

    public function evaluateThresholds(User $user, int $activePoints, string $tenantId = 'default'): array
    {
        $rules = $this->loadThresholds($tenantId);
        $triggered = [];
        $shouldSuspend = false;
        $shouldBan = false;

        foreach ($rules as $rule) {
            $threshold = (int)$rule['points_threshold'];
            $action = (string)$rule['action_type'];
            $targetRoleId = $rule['target_role_id'] !== null ? (int)$rule['target_role_id'] : null;

            if ($activePoints < $threshold) {
                if ($action === self::ACTION_ADD_SECONDARY_ROLE && $targetRoleId !== null && $targetRoleId > 0) {
                    $user->removeSecondaryRoleId($targetRoleId);
                }
                continue;
            }

            if ($action === self::ACTION_ADD_SECONDARY_ROLE && $targetRoleId !== null && $targetRoleId > 0) {
                $user->addSecondaryRoleId($targetRoleId);
            } elseif ($action === self::ACTION_TEMP_SUSPEND) {
                $shouldSuspend = true;
            } elseif ($action === self::ACTION_PERMANENT_BAN) {
                $shouldBan = true;
            }

            $triggered[] = [
                'points_threshold' => $threshold,
                'action_type' => $action,
                'target_role_id' => $targetRoleId,
                'duration_days' => $rule['duration_days'],
            ];
        }

        if ($shouldBan) {
            $user->setStatus(UserStatus::BANNED);
        } elseif ($shouldSuspend) {
            if (!$user->isBanned()) {
                $user->setStatus(UserStatus::SUSPENDED);
            }
        } elseif ($user->status === UserStatus::SUSPENDED->value) {
            $user->setStatus(UserStatus::ACTIVE);
        }

        $this->users?->save($user);

        if (!empty($triggered)) {
            $this->audit?->log('moderation.warning_thresholds_enforced', (int)($user->id ?? 0), [
                'active_points' => $activePoints,
                'triggered_actions' => $triggered,
            ]);
        }

        return $triggered;
    }
}
