<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Domain\Repository;

use App\Domain\Entities\ReputationPurchase;

interface PurchaseRepositoryInterface
{
    public function findByUser(int $userId): array;

    public function recordPurchase(int $userId, int $itemId, int $cost): ReputationPurchase;
}
