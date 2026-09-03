<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Infrastructure\Persistence;

use App\Database\Connection;
use App\Domain\Entities\ReputationShopItem;
use App\Modules\Engagement\Domain\Repository\ShopRepositoryInterface;
use PDO;

class DatabaseShopRepository implements ShopRepositoryInterface
{
    public function __construct(private Connection $connection)
    {
    }

    public function findActiveItems(): array
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->query('SELECT id, name, type, cost, config_json FROM reputation_shop_items WHERE is_active = 1 ORDER BY cost ASC');
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $items = [];
        foreach ($rows as $row) {
            $config = json_decode((string)$row['config_json'], true);
            $items[] = [
                'id' => (int)$row['id'],
                'name' => (string)$row['name'],
                'type' => (string)$row['type'],
                'cost' => (int)$row['cost'],
                'config' => is_array($config) ? $config : [],
            ];
        }

        return $items;
    }

    public function findById(int $id): ?ReputationShopItem
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare('SELECT id, name, type, cost, config_json, is_active FROM reputation_shop_items WHERE id = :id AND is_active = 1 LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            return null;
        }

        $item = new ReputationShopItem();
        $item->id = (int)$row['id'];
        $item->name = (string)$row['name'];
        $item->type = (string)$row['type'];
        $item->cost = (int)$row['cost'];
        $item->config_json = (string)$row['config_json'];
        $item->is_active = (bool)$row['is_active'];
        return $item;
    }

    public function purchaseItem(int $userId, int $itemId): array
    {
        $pdo = $this->connection->getPdo();

        $itemStmt = $pdo->prepare('SELECT id, name, type, cost, config_json, is_active FROM reputation_shop_items WHERE id = :id AND is_active = 1 LIMIT 1');
        $itemStmt->execute([':id' => $itemId]);
        $item = $itemStmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($item)) {
            return ['success' => false, 'error' => 'item_not_found'];
        }

        $cost = (int)$item['cost'];

        $userStmt = $pdo->prepare('SELECT id, reputation FROM users WHERE id = :id LIMIT 1');
        $userStmt->execute([':id' => $userId]);
        $user = $userStmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($user)) {
            return ['success' => false, 'error' => 'user_not_found'];
        }

        $currentReputation = (int)$user['reputation'];
        if ($currentReputation < $cost) {
            return ['success' => false, 'error' => 'insufficient_points'];
        }

        $type = (string)$item['type'];
        if ($type === 'title') {
            $existing = $pdo->prepare('SELECT id FROM reputation_purchases WHERE user_id = :u AND item_id = :i LIMIT 1');
            $existing->execute([':u' => $userId, ':i' => $itemId]);
            if ($existing->fetch()) {
                return ['success' => false, 'error' => 'already_owned'];
            }
        }

        $pdo->beginTransaction();
        try {
            $deduct = $pdo->prepare('UPDATE users SET reputation = reputation - :cost WHERE id = :id AND reputation >= :cost');
            $deduct->execute([':cost' => $cost, ':id' => $userId]);

            if ($deduct->rowCount() === 0) {
                $pdo->rollBack();
                return ['success' => false, 'error' => 'insufficient_points'];
            }

            $purchase = $pdo->prepare('INSERT INTO reputation_purchases (user_id, item_id, cost, item_type, config_json, purchased_at) VALUES (:u, :i, :c, :t, :cfg, :now)');
            $purchase->execute([
                ':u' => $userId,
                ':i' => $itemId,
                ':c' => $cost,
                ':t' => $type,
                ':cfg' => (string)$item['config_json'],
                ':now' => date('Y-m-d H:i:s'),
            ]);

            $pdo->commit();
            return ['success' => true, 'item_name' => (string)$item['name'], 'cost' => $cost];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function save(ReputationShopItem $item): void
    {
        $pdo = $this->connection->getPdo();
        if ($item->id === null) {
            $stmt = $pdo->prepare('INSERT INTO reputation_shop_items (name, type, cost, config_json, is_active) VALUES (:name, :type, :cost, :config_json, :is_active)');
            $stmt->execute([
                ':name' => $item->name,
                ':type' => $item->type,
                ':cost' => $item->cost,
                ':config_json' => $item->config_json,
                ':is_active' => $item->is_active ? 1 : 0,
            ]);
            $item->id = (int)$pdo->lastInsertId();
        } else {
            $stmt = $pdo->prepare('UPDATE reputation_shop_items SET name = :name, type = :type, cost = :cost, config_json = :config_json, is_active = :is_active WHERE id = :id');
            $stmt->execute([
                ':id' => $item->id,
                ':name' => $item->name,
                ':type' => $item->type,
                ':cost' => $item->cost,
                ':config_json' => $item->config_json,
                ':is_active' => $item->is_active ? 1 : 0,
            ]);
        }
    }
}
