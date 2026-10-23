<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\ReputationPurchase;
use App\Domain\Entities\ReputationShopItem;
use App\Domain\Entities\User;
use App\Domain\Repositories\ShopRepositoryInterface as LegacyShopRepositoryInterface;
use App\Modules\Engagement\Domain\Repository\ShopRepositoryInterface;

class DatabaseShopRepository implements ShopRepositoryInterface, LegacyShopRepositoryInterface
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

    public function findActiveItems(): array
    {
        $rows = $this->em->findBy(ReputationShopItem::class, ['is_active' => 1], ['cost' => 'ASC']);

        $items = [];
        foreach ($rows as $row) {
            $config = json_decode((string)$row->config_json, true);
            $items[] = [
                'id' => (int)$row->id,
                'name' => (string)$row->name,
                'type' => (string)$row->type,
                'cost' => (int)$row->cost,
                'config' => is_array($config) ? $config : [],
            ];
        }

        return $items;
    }

    public function findById(int $id): ?ReputationShopItem
    {
        $result = $this->em->findOneBy(ReputationShopItem::class, ['id' => $id, 'is_active' => 1]);
        return ($result instanceof ReputationShopItem) ? $result : null;
    }

    public function purchaseItem(int $userId, int $itemId): array
    {
        $item = $this->findById($itemId);
        if ($item === null) {
            return ['success' => false, 'error' => 'item_not_found'];
        }

        $cost = max(0, (int)$item->cost);

        $user = $this->em->find(User::class, $userId);
        if (!($user instanceof User)) {
            return ['success' => false, 'error' => 'user_not_found'];
        }

        $currentReputation = (int)$user->reputation;
        if ($currentReputation < $cost) {
            return ['success' => false, 'error' => 'insufficient_points'];
        }

        $type = (string)$item->type;

        return $this->em->transactional(function () use ($userId, $itemId, $cost, $type, $item): array {
            if ($type === 'title') {
                if ($this->em->exists(ReputationPurchase::class, ['user_id' => $userId, 'item_id' => $itemId])) {
                    return ['success' => false, 'error' => 'already_owned'];
                }
            }

            $deducted = $this->em->decrement(User::class, 'reputation', $cost, [
                'id' => $userId,
                'reputation' => ['>=', $cost],
            ]);

            if ($deducted === 0) {
                return ['success' => false, 'error' => 'insufficient_points'];
            }

            $purchase = new ReputationPurchase();
            $purchase->user_id = $userId;
            $purchase->item_id = $itemId;
            $purchase->cost = $cost;
            $purchase->item_type = $type;
            $purchase->config_json = (string)$item->config_json;
            $purchase->purchased_at = date('Y-m-d H:i:s');

            $this->em->save($purchase);

            return ['success' => true, 'item_name' => (string)$item->name, 'cost' => $cost];
        });
    }

    public function save(ReputationShopItem $item): void
    {
        $this->em->save($item);
    }
}
