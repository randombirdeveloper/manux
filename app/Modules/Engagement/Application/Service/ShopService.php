<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Application\Service;

use App\Modules\Engagement\Domain\Repository\ShopRepositoryInterface;

class ShopService
{
    private ShopRepositoryInterface $repository;

    public function __construct(ShopRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function getActiveItems(): array
    {
        return $this->repository->findActiveItems();
    }

    public function purchaseItem(int $userId, int $itemId): array
    {
        return $this->repository->purchaseItem($userId, $itemId);
    }
}
