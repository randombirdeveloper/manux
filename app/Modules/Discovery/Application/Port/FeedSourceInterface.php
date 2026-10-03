<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Application\Port;

interface FeedSourceInterface
{
    public function getSourceKey(): string;

    public function isAvailable(): bool;

    public function fetchCandidates(string $tenantId, int $limit = 500, array $options = []): array;

    public function hydrateCards(array $items, int $userId = 0): array;
}
