<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\ReputationPurchase;
use App\Domain\Entities\ReputationShopItem;
use App\Domain\Repositories\PurchaseRepositoryInterface as LegacyPurchaseRepositoryInterface;
use App\Modules\Engagement\Domain\Repository\PurchaseRepositoryInterface;

class DatabasePurchaseRepository implements PurchaseRepositoryInterface, LegacyPurchaseRepositoryInterface
{
    private EntityStoreInterface $em;

    public function __construct(
        ?Connection $connection = null,
        ?EntityStoreInterface $em = null
    ) {
        if ($em !== null) {
            $this->em = $em;
        } elseif ($connection !== null) {
            $this->em = new EntityManager($connection);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->em = app(EntityStoreInterface::class);
        } else {
            $this->em = new EntityManager();
        }
    }

    public function findByUser(int $userId): array
    {
        $purchases = $this->em->findBy(
            ReputationPurchase::class,
            ['user_id' => $userId],
            ['purchased_at' => 'DESC']
        );

        if (empty($purchases)) {
            return [];
        }

        $itemIds = array_values(array_unique(array_filter(
            array_map(static fn (ReputationPurchase $p): int => (int)$p->item_id, $purchases),
            static fn (int $id): bool => $id > 0
        )));

        $itemMap = [];
        if (!empty($itemIds)) {
            $items = $this->em->findBy(ReputationShopItem::class, ['id' => $itemIds]);
            foreach ($items as $item) {
                if ($item->id !== null) {
                    $itemMap[$item->id] = $item;
                }
            }
        }

        $results = [];
        foreach ($purchases as $p) {
            $item = $itemMap[$p->item_id] ?? null;
            $results[] = [
                'id' => (int)($p->id ?? 0),
                'item_id' => (int)$p->item_id,
                'cost' => (int)$p->cost,
                'purchased_at' => (string)$p->purchased_at,
                'item_name' => (string)($item?->name ?? ''),
                'item_type' => (string)($item?->type ?? $p->item_type),
            ];
        }

        return $results;
    }

    public function recordPurchase(int $userId, int $itemId, int $cost): ReputationPurchase
    {
        $purchase = new ReputationPurchase();
        $purchase->user_id = $userId;
        $purchase->item_id = $itemId;
        $purchase->cost = $cost;
        $purchase->purchased_at = date('Y-m-d H:i:s');

        $this->em->save($purchase);

        return $purchase;
    }
}
