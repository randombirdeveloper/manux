<?php

declare(strict_types=1);

namespace App\Plugins\WarningSystemPlugin\Services;

use App\Domain\Enums\WarningStatus;
use App\Domain\Entities\User;
use App\Domain\Repositories\UserRepositoryInterface;
use App\Modules\Moderation\Domain\Repository\WarningReasonRepositoryInterface;
use App\Modules\Moderation\Domain\Repository\WarningRepositoryInterface;
use App\Plugins\WarningSystemPlugin\Entities\UserWarning;
use App\Security\AuditLogger;

final class WarningEngine
{
    private WarningRepositoryInterface $warningRepository;
    private WarningReasonRepositoryInterface $reasonRepository;
    private ?UserRepositoryInterface $userRepository;
    private ?AuditLogger $auditLogger;

    public function __construct(
        ?WarningRepositoryInterface $warningRepository = null,
        ?WarningReasonRepositoryInterface $reasonRepository = null,
        ?UserRepositoryInterface $userRepository = null,
        ?AuditLogger $auditLogger = null
    ) {
        $this->warningRepository = $warningRepository ?? app(WarningRepositoryInterface::class);
        $this->reasonRepository = $reasonRepository ?? app(WarningReasonRepositoryInterface::class);
        $this->userRepository = $userRepository ?? (function_exists('app') && app()->has(UserRepositoryInterface::class) ? app(UserRepositoryInterface::class) : null);
        $this->auditLogger = $auditLogger ?? (function_exists('app') && app()->has(AuditLogger::class) ? app(AuditLogger::class) : null);
    }

    public function issueWarning(int $userId, int $moderatorId, ?int $reasonId, ?string $customReason = null, ?int $customPoints = null, ?int $durationDays = null): UserWarning
    {
        $points = 20;
        $days = 30;

        if ($reasonId !== null && $reasonId > 0) {
            $reason = $this->reasonRepository->findById($reasonId);
            if ($reason !== null) {
                $rData = (array)$reason;
                $points = (int)($rData['points'] ?? 20);
                $days = (int)($rData['duration_days'] ?? 30);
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
        $exp = strtotime("+{$days} days");
        $warning->expires_at = date('Y-m-d H:i:s', is_int($exp) ? $exp : time() + ($days * 86400));
        $warning->status = WarningStatus::ACTIVE->value;

        $this->warningRepository->save($warning);

        $this->checkAndEnforceAutoBan($userId);

        if ($this->auditLogger !== null) {
            $this->auditLogger->log('warning.issued', $moderatorId, [
                'target_user_id' => $userId,
                'points' => $points,
                'reason_id' => $reasonId,
                'custom_reason' => $customReason,
            ]);
        }

        return $warning;
    }

    public function getUserActiveWarningPoints(int $userId): int
    {
        return $this->warningRepository->activePoints($userId);
    }

    public function getUserActivePoints(int $userId): int
    {
        return $this->getUserActiveWarningPoints($userId);
    }

    public function getUserWarnings(int $userId): array
    {
        return $this->warningRepository->findByUser($userId);
    }

    public function checkAndEnforceAutoBan(int $userId): bool
    {
        $totalPoints = $this->getUserActiveWarningPoints($userId);

        if ($totalPoints >= 100) {
            if ($this->userRepository !== null) {
                $user = $this->userRepository->find($userId);
                if ($user instanceof User) {
                    $user->is_active = false;
                    $this->userRepository->save($user);

                    if ($this->auditLogger !== null) {
                        $this->auditLogger->log('user.auto_banned', $userId, [
                            'warning_points' => $totalPoints,
                            'reason' => 'Total warning level reached 100%',
                        ]);
                    }

                    return true;
                }
            }
        }

        return false;
    }

    public function revokeWarning(int $warningId, int $moderatorId): bool
    {
        $warning = $this->warningRepository->findById($warningId);
        if ($warning instanceof UserWarning) {
            $warning->status = WarningStatus::REVOKED->value;
            $this->warningRepository->save($warning);

            if ($this->auditLogger !== null) {
                $this->auditLogger->log('warning.revoked', $moderatorId, [
                    'warning_id' => $warningId,
                    'user_id' => $warning->user_id,
                ]);
            }

            return true;
        }

        return false;
    }
}
