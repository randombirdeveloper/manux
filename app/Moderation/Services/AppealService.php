<?php

declare(strict_types=1);

namespace App\Moderation\Services;

use App\Infrastructure\Persistence\DatabaseModerationRepository;

final class AppealService
{
    private DatabaseModerationRepository $repository;

    public function __construct(?DatabaseModerationRepository $repository = null)
    {
        $this->repository = $repository ?? new DatabaseModerationRepository();
    }

    public function createAppeal(
        int $userId,
        string $targetType,
        int $targetId,
        string $reason,
        ?int $verdictId = null,
        string $tenantId = 'default'
    ): array {
        $targetType = trim($targetType);
        $reason = trim($reason);

        if ($targetId <= 0 || $reason === '' || $targetType === '') {
            throw new \InvalidArgumentException('validation.required');
        }

        return $this->repository->createAppeal($userId, $targetType, $targetId, $reason, $verdictId, $tenantId);
    }

    public function getUserAppeals(int $userId, string $tenantId = 'default'): array
    {
        return $this->repository->getUserAppeals($userId, $tenantId);
    }

    public function getPendingAppeals(string $tenantId = 'default'): array
    {
        return $this->repository->getPendingAppeals($tenantId);
    }

    public function reviewAppeal(
        int $appealId,
        string $decision,
        ?string $notes,
        int $moderatorId,
        string $tenantId = 'default'
    ): bool {
        $allowedDecisions = ['approved', 'rejected'];
        if (!in_array($decision, $allowedDecisions, true)) {
            throw new \InvalidArgumentException('validation.in');
        }

        return $this->repository->reviewAppeal($appealId, $decision, $notes, $moderatorId, $tenantId);
    }
}
