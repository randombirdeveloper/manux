<?php

declare(strict_types=1);

namespace App\Application\Gamification;

use App\Database\Connection;
use App\Domain\Repositories\ShopRepositoryInterface;
use App\Infrastructure\Persistence\DatabaseShopRepository;

final class ShopService
{
    private ShopRepositoryInterface $repository;

    public function __construct(ShopRepositoryInterface|Connection $repositoryOrConnection)
    {
        $this->repository = ($repositoryOrConnection instanceof Connection)
            ? new DatabaseShopRepository($repositoryOrConnection)
            : $repositoryOrConnection;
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
