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
}
