<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Database\Connection;
use App\Domain\Entities\ReputationPurchase;
use App\Domain\Repositories\PurchaseRepositoryInterface;
use PDO;

final class DatabasePurchaseRepository implements PurchaseRepositoryInterface
{
    public function __construct(private Connection $connection)
    {
    }

    public function findByUser(int $userId): array
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare('SELECT p.id, p.item_id, p.cost_paid, p.created_at, i.name as item_name, i.type as item_type FROM reputation_purchases p JOIN reputation_shop_items i ON p.item_id = i.id WHERE p.user_id = :user_id ORDER BY p.created_at DESC');
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function recordPurchase(int $userId, int $itemId, int $cost): ReputationPurchase
    {
        $pdo = $this->connection->getPdo();
        $now = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare('INSERT INTO reputation_purchases (user_id, item_id, cost_paid, created_at) VALUES (:u, :i, :c, :t)');
        $stmt->execute([
            ':u' => $userId,
            ':i' => $itemId,
            ':c' => $cost,
            ':t' => $now,
        ]);

        $purchase = new ReputationPurchase();
        $purchase->id = (int)$pdo->lastInsertId();
        $purchase->user_id = $userId;
        $purchase->item_id = $itemId;
        $purchase->cost = $cost;
        $purchase->purchased_at = $now;
        return $purchase;
    }
}
