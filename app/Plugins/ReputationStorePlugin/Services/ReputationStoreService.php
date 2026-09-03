<?php

declare(strict_types=1);

namespace App\Plugins\ReputationStorePlugin\Services;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Badge;
use App\Domain\Entities\User;
use App\Domain\Entities\UserBadge;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Plugins\ReputationStorePlugin\Entities\ReputationPurchase;
use App\Plugins\ReputationStorePlugin\Entities\DailyQuest;
use App\Plugins\ReputationStorePlugin\Entities\ReputationShopItem;
use App\Plugins\ReputationStorePlugin\Repositories\ReputationStoreRepositoryInterface;

final class ReputationStoreService
{
    public function __construct(
        private readonly ReputationStoreRepositoryInterface $repository,
        private readonly EntityStoreInterface $entities
    ) {
    }

    public function dashboard(int $userId): array
    {
        $user = $this->entities->find(User::class, $userId);
        if (!$user instanceof User) {
            throw new NotFoundException(__('messages.user_not_found'));
        }
        return [
            'user' => $user,
            'quests' => $this->repository->activeQuests(),
            'items' => $this->repository->activeItems(),
            'streak' => $this->repository->updateStreak($userId, date('Y-m-d')),
            'purchases' => $this->repository->purchases($userId),
        ];
    }

    public function record(int $userId, string $event, int $amount = 1): array
    {
        $user = $this->entities->find(User::class, $userId);
        if (!$user instanceof User) {
            return [];
        }
        $completed = [];
        foreach ($this->repository->activeQuests() as $quest) {
            $criteria = json_decode($quest->criteria_json, true);
            if (!is_array($criteria) || ($criteria['event'] ?? '') !== $event) {
                continue;
            }
            $progress = $this->repository->progress($userId, $quest, $amount, date('Y-m-d'));
            if ($this->repository->claimReward($progress)) {
                $user->reputation += $quest->reward_points;
                $completed[] = $quest;
            }
        }
        if ($completed !== []) {
            $user->updated_at = date('Y-m-d H:i:s');
            $this->entities->save($user);
        }
        $this->repository->updateStreak($userId, date('Y-m-d'));
        return $completed;
    }

    public function purchase(int $userId, int $itemId): ReputationPurchase
    {
        return $this->entities->transactional(function () use ($userId, $itemId): ReputationPurchase {
            $user = $this->entities->find(User::class, $userId);
            $item = $this->repository->findItem($itemId);
            if (!$user instanceof User || $item === null || !$item->is_active) {
                throw new NotFoundException(__('plugins.reputation_store.item_not_found'));
            }
            if ($item->cost < 0 || $user->reputation < $item->cost) {
                throw new ValidationException(['reputation' => [__('plugins.reputation_store.insufficient_points')]]);
            }
            $user->reputation -= $item->cost;
            $user->updated_at = date('Y-m-d H:i:s');
            $this->entities->save($user);
            $purchase = new ReputationPurchase();
            $purchase->user_id = $userId;
            $purchase->item_id = $itemId;
            $purchase->cost = $item->cost;
            $purchase->item_type = $item->type;
            $purchase->config_json = $item->config_json;
            $config = json_decode($item->config_json, true);
            $config = is_array($config) ? $config : [];
            if ($item->type === 'hide_ads') {
                $days = max(1, (int)($config['days'] ?? 30));
                $purchase->expires_at = date('Y-m-d H:i:s', (int)strtotime('+' . $days . ' days'));
            }
            $this->repository->savePurchase($purchase);
            $this->applyPurchase($user, $item->type, $config);
            return $purchase;
        });
    }

    public function createQuest(string $name, string $description, string $event, int $target, int $reward): DailyQuest
    {
        if (trim($name) === '' || trim($event) === '' || $target < 1 || $reward < 0) {
            throw new ValidationException(['quest' => [__('errors.validation_failed')]]);
        }
        $quest = new DailyQuest();
        $quest->name = trim($name);
        $quest->description = trim($description);
        $quest->criteria_json = json_encode(['event' => trim($event), 'target' => $target], JSON_THROW_ON_ERROR);
        $quest->reward_points = $reward;
        $this->repository->saveQuest($quest);
        return $quest;
    }

    public function createItem(string $name, string $type, int $cost, string $config): ReputationShopItem
    {
        if (trim($name) === '' || !in_array($type, ['profile_frame', 'badge', 'username_style', 'hide_ads'], true) || $cost < 0 || !is_array(json_decode($config, true))) {
            throw new ValidationException(['item' => [__('errors.validation_failed')]]);
        }
        $item = new ReputationShopItem();
        $item->name = trim($name);
        $item->type = $type;
        $item->cost = $cost;
        $item->config_json = $config;
        $this->repository->saveItem($item);
        return $item;
    }

    public function toggle(string $resource, int $id): bool
    {
        return $resource === 'quest' ? $this->repository->toggleQuest($id) : ($resource === 'item' ? $this->repository->toggleItem($id) : false);
    }

    private function applyPurchase(User $user, string $type, array $config): void
    {
        if ($type === 'profile_frame') {
            $frameId = (int)($config['frame_id'] ?? 0);
            if ($frameId > 0) {
                $user->avatar_frame_id = $frameId;
                $this->entities->save($user);
            }
            return;
        }
        if ($type !== 'badge') {
            return;
        }
        $badgeId = (int)($config['badge_id'] ?? 0);
        if ($badgeId < 1 || !$this->entities->find(Badge::class, $badgeId) instanceof Badge) {
            return;
        }
        $existing = $this->entities->findOneBy(UserBadge::class, ['user_id' => $user->id, 'badge_id' => $badgeId]);
        if (!$existing instanceof UserBadge) {
            $badge = new UserBadge();
            $badge->user_id = (int)$user->id;
            $badge->badge_id = $badgeId;
            $this->entities->save($badge);
        }
    }
}
