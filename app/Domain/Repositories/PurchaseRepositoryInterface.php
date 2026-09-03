<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\ReputationPurchase;

interface PurchaseRepositoryInterface
{
    public function findByUser(int $userId): array;

    public function recordPurchase(int $userId, int $itemId, int $cost): ReputationPurchase;
}
