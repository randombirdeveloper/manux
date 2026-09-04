<?php

declare(strict_types=1);

namespace App\Plugins\ReputationStorePlugin\Repositories;

use App\Database\Connection;
use App\Plugins\ReputationStorePlugin\Entities\DailyQuest;
use App\Plugins\ReputationStorePlugin\Entities\ReputationPurchase;
use App\Plugins\ReputationStorePlugin\Entities\ReputationShopItem;
use App\Plugins\ReputationStorePlugin\Entities\UserQuestProgress;
use App\Plugins\ReputationStorePlugin\Entities\UserStreak;
use DateTimeImmutable;
use PDO;

final class DatabaseReputationStoreRepository implements ReputationStoreRepositoryInterface
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function transactional(callable $callback): mixed
    {
        return $this->connection->transactional($callback);
    }

    public function activeQuests(): array
    {
        $rows = $this->connection->getPdo()->query('SELECT * FROM daily_quests WHERE is_active = 1 ORDER BY id ASC');
        return $rows === false ? [] : array_map($this->hydrateQuest(...), $rows->fetchAll(PDO::FETCH_ASSOC));
    }

    public function activeItems(): array
    {
        $rows = $this->connection->getPdo()->query('SELECT * FROM reputation_shop_items WHERE is_active = 1 ORDER BY cost ASC, id ASC');
        return $rows === false ? [] : array_map($this->hydrateItem(...), $rows->fetchAll(PDO::FETCH_ASSOC));
    }

    public function findQuest(int $id): ?DailyQuest
    {
        $statement = $this->connection->getPdo()->prepare('SELECT * FROM daily_quests WHERE id = :id LIMIT 1');
        if (!$statement || !$statement->execute(['id' => $id])) {
            return null;
        }
        $row = $statement->fetch();
        return is_array($row) ? $this->hydrateQuest($row) : null;
    }

    public function findItem(int $id): ?ReputationShopItem
    {
        $statement = $this->connection->getPdo()->prepare('SELECT * FROM reputation_shop_items WHERE id = :id LIMIT 1');
        if (!$statement || !$statement->execute(['id' => $id])) {
            return null;
        }
        $row = $statement->fetch();
        return is_array($row) ? $this->hydrateItem($row) : null;
    }

    public function saveQuest(DailyQuest $quest): void
    {
        $statement = $this->connection->getPdo()->prepare('INSERT INTO daily_quests (name, description, criteria_json, reward_points, is_active, created_at) VALUES (:name, :description, :criteria_json, :reward_points, :is_active, :created_at)');
        $statement?->execute(['name' => $quest->name, 'description' => $quest->description, 'criteria_json' => $quest->criteria_json, 'reward_points' => $quest->reward_points, 'is_active' => $quest->is_active ? 1 : 0, 'created_at' => $quest->created_at]);
        $quest->id = (int)$this->connection->getPdo()->lastInsertId();
    }

    public function saveItem(ReputationShopItem $item): void
    {
        $statement = $this->connection->getPdo()->prepare('INSERT INTO reputation_shop_items (name, type, cost, config_json, is_active, created_at) VALUES (:name, :type, :cost, :config_json, :is_active, :created_at)');
        $statement?->execute(['name' => $item->name, 'type' => $item->type, 'cost' => $item->cost, 'config_json' => $item->config_json, 'is_active' => $item->is_active ? 1 : 0, 'created_at' => $item->created_at]);
        $item->id = (int)$this->connection->getPdo()->lastInsertId();
    }

    public function toggleQuest(int $id): bool
    {
        return $this->toggle('daily_quests', $id);
    }

    public function toggleItem(int $id): bool
    {
        return $this->toggle('reputation_shop_items', $id);
    }

    public function progress(int $userId, DailyQuest $quest, int $amount, string $date): UserQuestProgress
    {
        $pdo = $this->connection->getPdo();
        $statement = $pdo->prepare('SELECT * FROM user_quest_progress WHERE user_id = :user_id AND quest_id = :quest_id AND date = :date LIMIT 1');
        if ($statement && $statement->execute(['user_id' => $userId, 'quest_id' => $quest->id, 'date' => $date])) {
            $row = $statement->fetch();
        } else {
            $row = false;
        }
        $progress = is_array($row) ? $this->hydrateProgress($row) : new UserQuestProgress();
        $progress->user_id = $userId;
        $progress->quest_id = (int)$quest->id;
        $progress->date = $date;
        if ($progress->completed_at === null) {
            $criteria = json_decode($quest->criteria_json, true);
            $target = max(1, (int)(is_array($criteria) ? ($criteria['target'] ?? 1) : 1));
            $progress->progress = min($target, $progress->progress + max(0, $amount));
            if ($progress->progress >= $target) {
                $progress->completed_at = date('Y-m-d H:i:s');
            }
        }
        if ($progress->id === null) {
            $insert = $pdo->prepare('INSERT INTO user_quest_progress (user_id, quest_id, progress, completed_at, rewarded_at, date) VALUES (:user_id, :quest_id, :progress, :completed_at, :rewarded_at, :date)');
            if ($insert) {
                $insert->execute(['user_id' => $userId, 'quest_id' => $quest->id, 'progress' => $progress->progress, 'completed_at' => $progress->completed_at, 'rewarded_at' => $progress->rewarded_at, 'date' => $date]);
            }
            $progress->id = (int)$pdo->lastInsertId();
        } else {
            $update = $pdo->prepare('UPDATE user_quest_progress SET progress = :progress, completed_at = :completed_at WHERE id = :id');
            if ($update) {
                $update->execute(['progress' => $progress->progress, 'completed_at' => $progress->completed_at, 'id' => $progress->id]);
            }
        }
        return $progress;
    }

    public function claimReward(UserQuestProgress $progress): bool
    {
        if ($progress->id === null || $progress->completed_at === null || $progress->rewarded_at !== null) {
            return false;
        }
        $rewardedAt = date('Y-m-d H:i:s');
        $statement = $this->connection->getPdo()->prepare('UPDATE user_quest_progress SET rewarded_at = :rewarded_at WHERE id = :id AND rewarded_at IS NULL');
        if (!$statement || !$statement->execute(['rewarded_at' => $rewardedAt, 'id' => $progress->id]) || $statement->rowCount() !== 1) {
            return false;
        }
        $progress->rewarded_at = $rewardedAt;
        return true;
    }

    public function savePurchase(ReputationPurchase $purchase): void
    {
        $statement = $this->connection->getPdo()->prepare('INSERT INTO reputation_purchases (user_id, item_id, cost, item_type, config_json, expires_at, purchased_at) VALUES (:user_id, :item_id, :cost, :item_type, :config_json, :expires_at, :purchased_at)');
        if ($statement) {
            $statement->execute(['user_id' => $purchase->user_id, 'item_id' => $purchase->item_id, 'cost' => $purchase->cost, 'item_type' => $purchase->item_type, 'config_json' => $purchase->config_json, 'expires_at' => $purchase->expires_at, 'purchased_at' => $purchase->purchased_at]);
        }
        $purchase->id = (int)$this->connection->getPdo()->lastInsertId();
    }

    public function purchases(int $userId): array
    {
        $statement = $this->connection->getPdo()->prepare('SELECT * FROM reputation_purchases WHERE user_id = :user_id AND (expires_at IS NULL OR expires_at >= :now) ORDER BY purchased_at DESC');
        if (!$statement || !$statement->execute(['user_id' => $userId, 'now' => date('Y-m-d H:i:s')])) {
            return [];
        }
        return array_map($this->hydratePurchase(...), $statement->fetchAll(PDO::FETCH_ASSOC));
    }

    public function updateStreak(int $userId, string $date): UserStreak
    {
        $pdo = $this->connection->getPdo();
        $statement = $pdo->prepare('SELECT * FROM user_streaks WHERE user_id = :user_id LIMIT 1');
        if ($statement && $statement->execute(['user_id' => $userId])) {
            $row = $statement->fetch();
        } else {
            $row = false;
        }
        $streak = is_array($row) ? $this->hydrateStreak($row) : new UserStreak();
        $previousDate = $streak->last_activity_date;
        $streak->user_id = $userId;
        if ($previousDate !== $date) {
            $yesterday = (new DateTimeImmutable($date))->modify('-1 day')->format('Y-m-d');
            $streak->current_streak = $previousDate === $yesterday ? $streak->current_streak + 1 : 1;
            $streak->longest_streak = max($streak->longest_streak, $streak->current_streak);
            $streak->last_activity_date = $date;
        }
        if ($streak->id === null) {
            $insert = $pdo->prepare('INSERT INTO user_streaks (user_id, current_streak, longest_streak, last_activity_date) VALUES (:user_id, :current_streak, :longest_streak, :last_activity_date)');
            if ($insert) {
                $insert->execute(['user_id' => $userId, 'current_streak' => $streak->current_streak, 'longest_streak' => $streak->longest_streak, 'last_activity_date' => $streak->last_activity_date]);
            }
            $streak->id = (int)$pdo->lastInsertId();
        } else {
            $update = $pdo->prepare('UPDATE user_streaks SET current_streak = :current_streak, longest_streak = :longest_streak, last_activity_date = :last_activity_date WHERE id = :id');
            if ($update) {
                $update->execute(['current_streak' => $streak->current_streak, 'longest_streak' => $streak->longest_streak, 'last_activity_date' => $streak->last_activity_date, 'id' => $streak->id]);
            }
        }
        return $streak;
    }

    private function hydrateQuest(array $row): DailyQuest
    {
        $quest = new DailyQuest();
        $quest->id = (int)$row['id'];
        $quest->name = (string)$row['name'];
        $quest->description = (string)$row['description'];
        $quest->criteria_json = (string)$row['criteria_json'];
        $quest->reward_points = (int)$row['reward_points'];
        $quest->is_active = (bool)$row['is_active'];
        $quest->created_at = (string)$row['created_at'];
        return $quest;
    }

    private function hydrateItem(array $row): ReputationShopItem
    {
        $item = new ReputationShopItem();
        $item->id = (int)$row['id'];
        $item->name = (string)$row['name'];
        $item->type = (string)$row['type'];
        $item->cost = (int)$row['cost'];
        $item->config_json = (string)$row['config_json'];
        $item->is_active = (bool)$row['is_active'];
        $item->created_at = (string)$row['created_at'];
        return $item;
    }

    private function hydrateProgress(array $row): UserQuestProgress
    {
        $progress = new UserQuestProgress();
        $progress->id = (int)$row['id'];
        $progress->user_id = (int)$row['user_id'];
        $progress->quest_id = (int)$row['quest_id'];
        $progress->progress = (int)$row['progress'];
        $progress->completed_at = $row['completed_at'] === null ? null : (string)$row['completed_at'];
        $progress->rewarded_at = ($row['rewarded_at'] ?? null) === null ? null : (string)$row['rewarded_at'];
        $progress->date = (string)$row['date'];
        return $progress;
    }

    private function hydrateStreak(array $row): UserStreak
    {
        $streak = new UserStreak();
        $streak->id = (int)$row['id'];
        $streak->user_id = (int)$row['user_id'];
        $streak->current_streak = (int)$row['current_streak'];
        $streak->longest_streak = (int)$row['longest_streak'];
        $streak->last_activity_date = (string)$row['last_activity_date'];
        return $streak;
    }

    private function hydratePurchase(array $row): ReputationPurchase
    {
        $purchase = new ReputationPurchase();
        $purchase->id = (int)$row['id'];
        $purchase->user_id = (int)$row['user_id'];
        $purchase->item_id = (int)$row['item_id'];
        $purchase->cost = (int)$row['cost'];
        $purchase->item_type = (string)$row['item_type'];
        $purchase->config_json = (string)$row['config_json'];
        $purchase->expires_at = $row['expires_at'] === null ? null : (string)$row['expires_at'];
        $purchase->purchased_at = (string)$row['purchased_at'];
        return $purchase;
    }

    public function deductReputation(int $userId, int $cost): bool
    {
        $now = date('Y-m-d H:i:s');
        $statement = $this->connection->getPdo()->prepare('UPDATE users SET reputation = reputation - :cost, updated_at = :now WHERE id = :id AND reputation >= :cost');
        if (!$statement || !$statement->execute(['cost' => $cost, 'now' => $now, 'id' => $userId])) {
            return false;
        }
        return $statement->rowCount() > 0;
    }

    private function toggle(string $table, int $id): bool
    {
        $statement = $this->connection->getPdo()->prepare("UPDATE {$table} SET is_active = CASE WHEN is_active = 1 THEN 0 ELSE 1 END WHERE id = :id");
        return $statement !== false && $statement->execute(['id' => $id]) && $statement->rowCount() === 1;
    }
}
