<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Domain\Repository;

use App\Domain\Entities\ReputationShopItem;

interface ShopRepositoryInterface
{
    public function findActiveItems(): array;

    public function findById(int $id): ?ReputationShopItem;

    public function purchaseItem(int $userId, int $itemId): array;

    public function save(ReputationShopItem $item): void;
}
