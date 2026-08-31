<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Entities\Badge;
use App\Domain\Entities\Category;
use App\Domain\Entities\Tag;
use PHPUnit\Framework\TestCase;

final class IsActiveEntitiesTest extends TestCase
{
    public function testTagHasIsActivePropertyByDefault(): void
    {
        $tag = new Tag();
        $this->assertTrue(property_exists($tag, 'is_active'));
        $this->assertTrue($tag->is_active);
    }

    public function testBadgeHasIsActivePropertyByDefault(): void
    {
        $badge = new Badge();
        $this->assertTrue(property_exists($badge, 'is_active'));
        $this->assertTrue($badge->is_active);
    }

    public function testCategoryHasIsActivePropertyByDefault(): void
    {
        $category = new Category();
        $this->assertTrue(property_exists($category, 'is_active'));
        $this->assertTrue($category->is_active);
    }

    public function testTagCanBeDeactivated(): void
    {
        $tag = new Tag();
        $tag->is_active = false;
        $this->assertFalse($tag->is_active);
    }

    public function testBadgeCanBeDeactivated(): void
    {
        $badge = new Badge();
        $badge->is_active = false;
        $this->assertFalse($badge->is_active);
    }

    public function testCategoryCanBeDeactivated(): void
    {
        $category = new Category();
        $category->is_active = false;
        $this->assertFalse($category->is_active);
    }

    public function testBadgeMinReputationFiltersInactiveBadges(): void
    {
        $activeBadge = new Badge();
        $activeBadge->id = 1;
        $activeBadge->name = 'Active';
        $activeBadge->min_reputation = 50;
        $activeBadge->is_active = true;

        $inactiveBadge = new Badge();
        $inactiveBadge->id = 2;
        $inactiveBadge->name = 'Inactive';
        $inactiveBadge->min_reputation = 50;
        $inactiveBadge->is_active = false;

        $mockEm = $this->createMock(\App\Application\Contracts\EntityStoreInterface::class);
        $mockEm->method('findAll')->willReturn([$activeBadge, $inactiveBadge]);

        $repo = new \App\Infrastructure\Persistence\EntityManagerBadgeRepository($mockEm);
        $result = $repo->findByMinReputation(100);

        $this->assertCount(1, $result);
        $this->assertSame(1, $result[0]->id);
    }
}
