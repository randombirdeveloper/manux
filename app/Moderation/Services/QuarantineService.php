<?php

declare(strict_types=1);

namespace App\Moderation\Services;

use App\Infrastructure\Persistence\DatabaseModerationRepository;

final class QuarantineService
{
    private DatabaseModerationRepository $repository;

    public function __construct(?DatabaseModerationRepository $repository = null)
    {
        $this->repository = $repository ?? new DatabaseModerationRepository();
    }

    public function quarantineContent(int $verdictId, string $contentType, int $contentId, string $contentSnapshot, string $tenantId = 'default'): int
    {
        return $this->repository->quarantineContent($verdictId, $contentType, $contentId, $contentSnapshot, $tenantId);
    }

    public function getPendingQuarantine(string $tenantId = 'default'): array
    {
        return $this->repository->getPendingQuarantine($tenantId);
    }

    public function resolveQuarantine(int $quarantineId, string $resolution, int $moderatorId, string $tenantId = 'default'): bool
    {
        return $this->repository->resolveQuarantine($quarantineId, $resolution, $moderatorId, $tenantId);
    }

    public function recordFeedback(int $verdictId, string $feedback, ?string $notes, int $moderatorId, string $tenantId = 'default'): bool
    {
        return $this->repository->recordFeedback($verdictId, $feedback, $notes, $moderatorId, $tenantId);
    }
}
