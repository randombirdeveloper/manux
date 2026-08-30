<?php

declare(strict_types=1);

namespace App\Plugins\WarningSystemPlugin\Services;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Domain\Entities\User;
use App\Plugins\WarningSystemPlugin\Entities\UserWarning;
use App\Plugins\WarningSystemPlugin\Entities\WarningReason;
use App\Security\AuditLogger;
use PDO;

final class WarningEngine
{
    private EntityStoreInterface $em;
    private Connection $connection;
    private ?AuditLogger $auditLogger;

    public function __construct(
        ?EntityStoreInterface $em = null,
        ?Connection $connection = null,
        ?AuditLogger $auditLogger = null
    ) {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : null);
        $this->connection = $connection ?? (app()->has(Connection::class) ? app(Connection::class) : new Connection());
        $this->auditLogger = $auditLogger ?? (app()->has(AuditLogger::class) ? app(AuditLogger::class) : null);
    }

    public function issueWarning(int $userId, int $moderatorId, ?int $reasonId, ?string $customReason = null, ?int $customPoints = null, ?int $durationDays = null): UserWarning
    {
        $points = 20;
        $days = 30;

        if ($reasonId !== null && $reasonId > 0) {
            $reason = $this->em->find(WarningReason::class, $reasonId);
            if ($reason instanceof WarningReason) {
                $points = $reason->points;
                $days = $reason->duration_days;
            }
        }

        if ($customPoints !== null && $customPoints > 0) {
            $points = $customPoints;
        }
        if ($durationDays !== null && $durationDays > 0) {
            $days = $durationDays;
        }

        $warning = new UserWarning();
        $warning->user_id = $userId;
        $warning->moderator_id = $moderatorId;
        $warning->reason_id = $reasonId;
        $warning->custom_reason = $customReason;
        $warning->points = $points;
        $warning->expires_at = date('Y-m-d H:i:s', strtotime("+{$days} days"));
        $warning->status = 'active';

        $this->em->persist($warning);
        $this->em->flush();

        $this->checkAndEnforceAutoBan($userId);

        if ($this->auditLogger !== null) {
            $this->auditLogger->log($moderatorId, 'warning.issued', 'user', $userId, [
                'points' => $points,
                'reason_id' => $reasonId,
                'custom_reason' => $customReason,
            ]);
        }

        return $warning;
    }

    public function getUserActiveWarningPoints(int $userId): int
    {
        $pdo = $this->connection->getPdo();
        $now = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(points), 0) FROM `user_warnings` WHERE `user_id` = ? AND `status` = 'active' AND (`expires_at` IS NULL OR `expires_at` > ?)");
        $stmt->execute([$userId, $now]);
        return (int)$stmt->fetchColumn();
    }

    public function getUserActivePoints(int $userId): int
    {
        return $this->getUserActiveWarningPoints($userId);
    }

    public function getUserWarnings(int $userId): array
    {
        return $this->em->findBy(UserWarning::class, ['user_id' => $userId]);
    }

    public function checkAndEnforceAutoBan(int $userId): bool
    {
        $totalPoints = $this->getUserActiveWarningPoints($userId);

        if ($totalPoints >= 100) {
            $user = $this->em->find(User::class, $userId);
            if ($user instanceof User) {
                if (property_exists($user, 'is_banned')) {
                    $user->is_banned = true;
                }
                if (property_exists($user, 'is_active')) {
                    $user->is_active = false;
                }
                if (property_exists($user, 'status')) {
                    $user->status = 'banned';
                }
                $this->em->persist($user);
                $this->em->flush();

                if ($this->auditLogger !== null) {
                    $this->auditLogger->log(0, 'user.auto_banned', 'user', $userId, [
                        'warning_points' => $totalPoints,
                        'reason' => 'Total warning level reached 100%',
                    ]);
                }

                return true;
            }
        }

        return false;
    }

    public function revokeWarning(int $warningId, int $moderatorId): bool
    {
        $warning = $this->em->find(UserWarning::class, $warningId);
        if ($warning instanceof UserWarning) {
            $warning->status = 'revoked';
            $this->em->persist($warning);
            $this->em->flush();

            if ($this->auditLogger !== null) {
                $this->auditLogger->log($moderatorId, 'warning.revoked', 'user_warning', $warningId, [
                    'user_id' => $warning->user_id,
                ]);
            }

            return true;
        }

        return false;
    }
}
