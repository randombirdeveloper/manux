<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins\ReputationStore;

use App\Domain\Entities\Badge;
use App\Domain\Entities\User;
use App\Domain\Entities\UserBadge;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Http\Psr7Request;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Plugins\ReputationStorePlugin\Controllers\AdminReputationStoreController;
use App\Plugins\ReputationStorePlugin\Entities\DailyQuest;
use App\Plugins\ReputationStorePlugin\Entities\ReputationPurchase;
use App\Plugins\ReputationStorePlugin\Entities\ReputationShopItem;
use App\Plugins\ReputationStorePlugin\Entities\UserQuestProgress;
use App\Plugins\ReputationStorePlugin\Entities\UserStreak;
use App\Plugins\ReputationStorePlugin\Repositories\ReputationStoreRepositoryInterface;
use App\Plugins\ReputationStorePlugin\Services\ReputationStoreService;
use App\View\TemplateEngine;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeEntityStore;
use Tests\Support\RouteFixtureFactory;

final class ReputationStoreTest extends TestCase
{
    private FakeEntityStore $entities;
    private ReputationStoreRepositoryInterface $repository;
    private ReputationStoreService $service;

    protected function setUp(): void
    {
        $this->entities = new FakeEntityStore();

        $this->repository = new class () implements ReputationStoreRepositoryInterface {
            public array $quests = [];
            public array $items = [];
            public array $progressList = [];
            public array $purchasesList = [];
            public array $streaks = [];
            private int $questSeq = 1;
            private int $itemSeq = 1;

            public function activeQuests(): array
            {
                return array_values(array_filter($this->quests, fn ($q) => $q->is_active));
            }

            public function activeItems(): array
            {
                return array_values(array_filter($this->items, fn ($i) => $i->is_active));
            }

            public function findQuest(int $id): ?DailyQuest
            {
                return $this->quests[$id] ?? null;
            }

            public function findItem(int $id): ?ReputationShopItem
            {
                return $this->items[$id] ?? null;
            }

            public function progress(int $userId, DailyQuest $quest, int $amount, string $date): UserQuestProgress
            {
                $key = "{$userId}_{$quest->id}_{$date}";
                if (!isset($this->progressList[$key])) {
                    $prog = new UserQuestProgress();
                    $prog->user_id = $userId;
                    $prog->quest_id = (int)$quest->id;
                    $prog->date = $date;
                    $prog->progress = 0;
                    $prog->completed_at = null;
                    $prog->rewarded_at = null;
                    $this->progressList[$key] = $prog;
                }
                $prog = $this->progressList[$key];
                $prog->progress += $amount;
                $crit = json_decode($quest->criteria_json, true) ?: [];
                $target = (int)($crit['target'] ?? 1);
                if ($prog->progress >= $target) {
                    $prog->completed_at = date('Y-m-d H:i:s');
                }
                return $prog;
            }

            public function claimReward(UserQuestProgress $progress): bool
            {
                if ($progress->completed_at !== null && $progress->rewarded_at === null) {
                    $progress->rewarded_at = date('Y-m-d H:i:s');
                    return true;
                }
                return false;
            }

            public function updateStreak(int $userId, string $date): \App\Plugins\ReputationStorePlugin\Entities\UserStreak
            {
                $streak = new \App\Plugins\ReputationStorePlugin\Entities\UserStreak();
                $streak->user_id = $userId;
                $streak->current_streak = 3;
                $streak->longest_streak = 5;
                $streak->last_activity_date = $date;
                $this->streaks[$userId] = $streak;
                return $streak;
            }

            public function purchases(int $userId): array
            {
                return array_values(array_filter($this->purchasesList, fn ($p) => $p->user_id === $userId));
            }

            public function deductReputation(int $userId, int $cost): bool
            {
                return true;
            }

            public function savePurchase(ReputationPurchase $purchase): void
            {
                $this->purchasesList[] = $purchase;
            }

            public function saveQuest(DailyQuest $quest): void
            {
                if (empty($quest->id)) {
                    $quest->id = $this->questSeq++;
                }
                $quest->is_active = true;
                $this->quests[$quest->id] = $quest;
            }

            public function saveItem(ReputationShopItem $item): void
            {
                if (empty($item->id)) {
                    $item->id = $this->itemSeq++;
                }
                $item->is_active = true;
                $this->items[$item->id] = $item;
            }

            public function toggleQuest(int $id): bool
            {
                if (isset($this->quests[$id])) {
                    $this->quests[$id]->is_active = !$this->quests[$id]->is_active;
                    return true;
                }
                return false;
            }

            public function toggleItem(int $id): bool
            {
                if (isset($this->items[$id])) {
                    $this->items[$id]->is_active = !$this->items[$id]->is_active;
                    return true;
                }
                return false;
            }

            public function transactional(callable $callback): mixed
            {
                return $callback();
            }
        };

        $userRepo = new \App\Infrastructure\Persistence\EntityManagerUserRepository($this->entities);
        $badgeRepo = new \App\Infrastructure\Persistence\EntityManagerBadgeRepository($this->entities);
        $userBadgeRepo = new \App\Modules\Engagement\Infrastructure\Persistence\DatabaseUserBadgeRepository($this->entities);
        $this->service = new ReputationStoreService($this->repository, $userRepo, $badgeRepo, $userBadgeRepo);
    }

    public function testDashboardReturnsUserDataAndQuests(): void
    {
        $user = new User();
        $user->id = 1;
        $user->username = 'tester';
        $user->reputation = 250;
        $this->entities->save($user);

        $dashboard = $this->service->dashboard(1);

        self::assertSame($user, $dashboard['user']);
        self::assertIsArray($dashboard['quests']);
        self::assertIsArray($dashboard['items']);
        self::assertSame(3, $dashboard['streak']->current_streak);
    }

    public function testDashboardThrowsNotFoundExceptionForMissingUser(): void
    {
        $this->expectException(NotFoundException::class);
        $this->service->dashboard(999);
    }

    public function testRecordProgressClaimsRewardWhenTargetReached(): void
    {
        $user = new User();
        $user->id = 5;
        $user->username = 'gamer';
        $user->reputation = 100;
        $this->entities->save($user);

        $quest = $this->service->createQuest('Post 2 Replies', 'Reply to two threads', 'post_created', 2, 50);

        $completed1 = $this->service->record(5, 'post_created', 1);
        self::assertEmpty($completed1);
        self::assertSame(100, $user->reputation);

        $completed2 = $this->service->record(5, 'post_created', 1);
        self::assertCount(1, $completed2);
        self::assertSame($quest->id, $completed2[0]->id);
        self::assertSame(150, $user->reputation);
    }

    public function testPurchaseItemDeductsReputationAndGrantsBadge(): void
    {
        $badge = new Badge();
        $badge->id = 10;
        $badge->name = 'VIP Badge';
        $this->entities->save($badge);

        $user = new User();
        $user->id = 7;
        $user->username = 'buyer';
        $user->reputation = 300;
        $this->entities->save($user);

        $item = $this->service->createItem('VIP Badge Unlock', 'badge', 120, json_encode(['badge_id' => 10]));

        $purchase = $this->service->purchase(7, $item->id);

        self::assertInstanceOf(ReputationPurchase::class, $purchase);
        self::assertSame(180, $user->reputation);
        self::assertSame(120, $purchase->cost);

        $userBadge = $this->entities->findOneBy(UserBadge::class, ['user_id' => 7, 'badge_id' => 10]);
        self::assertInstanceOf(UserBadge::class, $userBadge);
    }

    public function testPurchaseWithInsufficientPointsThrowsValidationException(): void
    {
        $user = new User();
        $user->id = 8;
        $user->username = 'poor_user';
        $user->reputation = 20;
        $this->entities->save($user);

        $item = $this->service->createItem('Expensive Item', 'badge', 100, json_encode(['badge_id' => 1]));

        $this->expectException(ValidationException::class);
        $this->service->purchase(8, $item->id);
    }

    public function testPurchaseMissingOrInactiveItemThrowsNotFound(): void
    {
        $user = new User();
        $user->id = 9;
        $user->reputation = 500;
        $this->entities->save($user);

        $this->expectException(NotFoundException::class);
        $this->service->purchase(9, 9999);
    }

    public function testCreateQuestValidationFailure(): void
    {
        $this->expectException(ValidationException::class);
        $this->service->createQuest('', 'Invalid quest', 'event', 0, -10);
    }

    public function testCreateItemValidationFailure(): void
    {
        $this->expectException(ValidationException::class);
        $this->service->createItem('Bad Item', 'invalid_type', -5, 'not-json');
    }

    public function testToggleQuestAndItem(): void
    {
        $quest = $this->service->createQuest('Daily Login', 'Log in once', 'login', 1, 10);
        self::assertTrue($quest->is_active);

        $toggled = $this->service->toggle('quest', $quest->id);
        self::assertTrue($toggled);
        self::assertFalse($quest->is_active);

        $item = $this->service->createItem('Custom Frame', 'profile_frame', 50, json_encode(['frame_id' => 1]));
        self::assertTrue($item->is_active);

        $this->service->toggle('item', $item->id);
        self::assertFalse($item->is_active);
    }

    public function testAdminReputationStoreControllerFlows(): void
    {
        $user = new User();
        $user->id = 1;
        $user->username = 'admin';
        $user->reputation = 1000;
        $this->entities->save($user);

        $responder = new AdminResponder(new TemplateEngine(), new Translator());
        $translator = new Translator();

        $controller = new AdminReputationStoreController($this->service, $responder, $translator);

        $createQuestRequest = RouteFixtureFactory::createRequest('POST', route_path('admin.reputation_store.quests.create'), [], [
            'name' => 'Admin Created Quest',
            'description' => 'Test description',
            'event' => 'post_created',
            'target' => 3,
            'reward' => 25,
        ], [], 1);

        $resp = $controller->createQuest($createQuestRequest);
        self::assertSame(302, $resp->getStatusCode());

        $createItemRequest = RouteFixtureFactory::createRequest('POST', route_path('admin.reputation_store.items.create'), [], [
            'name' => 'Admin Created Frame',
            'type' => 'profile_frame',
            'cost' => 80,
            'config' => json_encode(['frame_id' => 2]),
        ], [], 1);

        $respItem = $controller->createItem($createItemRequest);
        self::assertSame(302, $respItem->getStatusCode());

        $toggleRequest = RouteFixtureFactory::createRequest('POST', '/admin/reputation-store/toggle/quest/1', [], [], [], 1);
        $respToggle = $controller->toggle($toggleRequest, 'quest', 1);
        self::assertSame(302, $respToggle->getStatusCode());
    }
}
