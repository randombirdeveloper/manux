<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Application\Port;

interface ContinueHubQueryPortInterface
{
    public function getInProgressReads(int $userId, string $tenantId): array;

    public function getFollowedUpdates(int $userId, string $tenantId): array;

    public function getActiveDrafts(int $userId, string $tenantId): array;

    public function getUnansweredTopics(int $userId, string $tenantId): array;
}
