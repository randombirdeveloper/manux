<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Application\Admin\Badges\BadgeCommandService;
use App\Application\Admin\Badges\BadgeWriteData;
use App\Cqrs\Queries\Admin\BadgeQueryService;
use App\Domain\Entities\Badge;
use App\Exceptions\ValidationException;
use App\Infrastructure\Persistence\EntityManagerBadgeRepository;
use App\Validation\Validator;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeEntityStore;

final class AdminBadgeCommandAndQueryServiceTest extends TestCase
{
    private FakeEntityStore $store;
    private Validator $validator;
    private BadgeCommandService $commandService;
    private BadgeQueryService $queryService;

    protected function setUp(): void
    {
        $this->store = new FakeEntityStore();
        $this->validator = new Validator($this->store);
        $badgeRepo = new EntityManagerBadgeRepository($this->store);
        $this->commandService = new BadgeCommandService($badgeRepo, $this->validator);
        $this->queryService = new BadgeQueryService($badgeRepo);
    }

    public function testCreateBadgeSuccess(): void
    {
        $data = new BadgeWriteData(
            name: 'Master Contributor',
            description: 'Awarded for exceptional community contributions',
            icon: 'award',
            minimumReputation: 500,
            active: true
        );

        $badge = $this->commandService->create($data);

        self::assertInstanceOf(Badge::class, $badge);
        self::assertSame('Master Contributor', $badge->name);
        self::assertSame('Awarded for exceptional community contributions', $badge->description);
        self::assertSame('award', $badge->icon);
        self::assertSame(500, $badge->min_reputation);
        self::assertTrue($badge->is_active);

        $persisted = $this->store->find(Badge::class, $badge->id);
        self::assertSame($badge, $persisted);
    }

    public function testCreateBadgeValidationFailureThrowsException(): void
    {
        $data = new BadgeWriteData(
            name: 'A',
            description: 'Too short name',
            icon: 'award',
            minimumReputation: 10,
            active: true
        );

        $this->expectException(ValidationException::class);
        $this->commandService->create($data);
    }

    public function testUpdateBadgeSuccess(): void
    {
        $badge = new Badge();
        $badge->name = 'Initial Badge';
        $badge->description = 'Initial Description';
        $badge->icon = 'star';
        $badge->min_reputation = 50;
        $badge->is_active = true;
        $this->store->save($badge);

        $updateData = new BadgeWriteData(
            name: 'Updated Badge Name',
            description: 'Updated Description',
            icon: 'star-gold',
            minimumReputation: 150,
            active: false
        );

        $result = $this->commandService->update($badge->id, $updateData);

        self::assertInstanceOf(Badge::class, $result);
        self::assertSame('Updated Badge Name', $result->name);
        self::assertSame('Updated Description', $result->description);
        self::assertSame('star-gold', $result->icon);
        self::assertSame(150, $result->min_reputation);
        self::assertFalse($result->is_active);
    }

    public function testUpdateBadgeNotFoundReturnsNull(): void
    {
        $updateData = new BadgeWriteData(
            name: 'Ghost Badge',
            description: 'Does not exist',
            icon: 'ghost',
            minimumReputation: 0,
            active: true
        );

        $result = $this->commandService->update(9999, $updateData);

        self::assertNull($result);
    }

    public function testUpdateBadgeValidationFailureThrowsException(): void
    {
        $badge = new Badge();
        $badge->name = 'Valid Badge';
        $badge->description = 'Valid Description';
        $badge->icon = 'star';
        $badge->min_reputation = 10;
        $badge->is_active = true;
        $this->store->save($badge);

        $invalidData = new BadgeWriteData(
            name: '',
            description: 'Invalid update',
            icon: 'star',
            minimumReputation: 10,
            active: true
        );

        $this->expectException(ValidationException::class);
        $this->commandService->update($badge->id, $invalidData);
    }

    public function testDeleteBadgeSuccess(): void
    {
        $badge = new Badge();
        $badge->name = 'Badge to Delete';
        $badge->description = 'Will be deleted';
        $badge->icon = 'trash';
        $badge->min_reputation = 0;
        $badge->is_active = true;
        $this->store->save($badge);

        $success = $this->commandService->delete($badge->id);

        self::assertTrue($success);
        self::assertNull($this->store->find(Badge::class, $badge->id));
    }

    public function testDeleteBadgeNotFoundReturnsFalse(): void
    {
        $success = $this->commandService->delete(8888);

        self::assertFalse($success);
    }

    public function testBulkActivateAndDeactivateBadges(): void
    {
        $badge1 = new Badge();
        $badge1->name = 'Badge One';
        $badge1->is_active = false;
        $this->store->save($badge1);

        $badge2 = new Badge();
        $badge2->name = 'Badge Two';
        $badge2->is_active = false;
        $this->store->save($badge2);

        $this->commandService->bulk('activate', [$badge1->id, $badge2->id]);

        self::assertTrue($this->store->find(Badge::class, $badge1->id)->is_active);
        self::assertTrue($this->store->find(Badge::class, $badge2->id)->is_active);

        $this->commandService->bulk('deactivate', [$badge1->id]);

        self::assertFalse($this->store->find(Badge::class, $badge1->id)->is_active);
        self::assertTrue($this->store->find(Badge::class, $badge2->id)->is_active);
    }

    public function testBulkDeleteBadges(): void
    {
        $badge1 = new Badge();
        $badge1->name = 'Badge A';
        $this->store->save($badge1);

        $badge2 = new Badge();
        $badge2->name = 'Badge B';
        $this->store->save($badge2);

        $this->commandService->bulk('delete', [$badge1->id, $badge2->id]);

        self::assertNull($this->store->find(Badge::class, $badge1->id));
        self::assertNull($this->store->find(Badge::class, $badge2->id));
    }

    public function testBulkIgnoresInvalidAction(): void
    {
        $badge = new Badge();
        $badge->name = 'Unchanged Badge';
        $badge->is_active = true;
        $this->store->save($badge);

        $this->commandService->bulk('unsupported_action', [$badge->id]);

        self::assertNotNull($this->store->find(Badge::class, $badge->id));
        self::assertTrue($this->store->find(Badge::class, $badge->id)->is_active);
    }

    public function testGetBadgesByMinimumReputationReturnsSortedBadges(): void
    {
        $badgeHigh = new Badge();
        $badgeHigh->name = 'Gold Medal';
        $badgeHigh->min_reputation = 1000;
        $this->store->save($badgeHigh);

        $badgeLow = new Badge();
        $badgeLow->name = 'Bronze Medal';
        $badgeLow->min_reputation = 50;
        $this->store->save($badgeLow);

        $badgeMid = new Badge();
        $badgeMid->name = 'Silver Medal';
        $badgeMid->min_reputation = 250;
        $this->store->save($badgeMid);

        $badges = $this->queryService->getBadgesByMinimumReputation();

        self::assertCount(3, $badges);
        self::assertSame('Bronze Medal', $badges[0]->name);
        self::assertSame('Silver Medal', $badges[1]->name);
        self::assertSame('Gold Medal', $badges[2]->name);
    }

    public function testGetBadgeByIdReturnsMatchingBadgeOrNull(): void
    {
        $badge = new Badge();
        $badge->name = 'Specific Badge';
        $this->store->save($badge);

        $found = $this->queryService->getBadgeById($badge->id);
        self::assertInstanceOf(Badge::class, $found);
        self::assertSame('Specific Badge', $found->name);

        $missing = $this->queryService->getBadgeById(9999);
        self::assertNull($missing);
    }
}
