<?php

declare(strict_types=1);

namespace App\Plugins\ReputationStorePlugin\Repositories;

use App\Plugins\ReputationStorePlugin\Entities\DailyQuest;
use App\Plugins\ReputationStorePlugin\Entities\ReputationPurchase;
use App\Plugins\ReputationStorePlugin\Entities\ReputationShopItem;
use App\Plugins\ReputationStorePlugin\Entities\UserQuestProgress;
use App\Plugins\ReputationStorePlugin\Entities\UserStreak;

interface ReputationStoreRepositoryInterface
{
    public function activeQuests(): array;

    public function activeItems(): array;

    public function findQuest(int $id): ?DailyQuest;

    public function findItem(int $id): ?ReputationShopItem;

    public function saveQuest(DailyQuest $quest): void;

    public function saveItem(ReputationShopItem $item): void;

    public function toggleQuest(int $id): bool;

    public function toggleItem(int $id): bool;

    public function progress(int $userId, DailyQuest $quest, int $amount, string $date): UserQuestProgress;

    public function claimReward(UserQuestProgress $progress): bool;

    public function savePurchase(ReputationPurchase $purchase): void;

    public function purchases(int $userId): array;

    public function updateStreak(int $userId, string $date): UserStreak;

    public function deductReputation(int $userId, int $cost): bool;

    public function transactional(callable $callback): mixed;
}
