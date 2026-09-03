<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

interface DigestDeliveryRepositoryInterface
{
    public function findPendingUsers(string $frequency, string $since): array;

    public function recordDelivery(int $userId, string $frequency): void;
}
