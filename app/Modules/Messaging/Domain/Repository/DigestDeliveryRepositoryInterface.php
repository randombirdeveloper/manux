<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Domain\Repository;

interface DigestDeliveryRepositoryInterface
{
    public function findPendingUsers(string $frequency, string $since): array;

    public function recordDelivery(int $userId, string $frequency): void;
}
