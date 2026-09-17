<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\ForumStatsPolicy;
use PHPUnit\Framework\TestCase;

class ForumStatsPolicyTest extends TestCase
{
    public function testAllowsForumIndexAndCategoriesIndex(): void
    {
        $this->assertTrue(ForumStatsPolicy::shouldDisplay('forum.index'));
        $this->assertTrue(ForumStatsPolicy::shouldDisplay('categories.index'));
    }

    public function testDisallowsOtherRoutes(): void
    {
        $this->assertFalse(ForumStatsPolicy::shouldDisplay('user.profile'));
        $this->assertFalse(ForumStatsPolicy::shouldDisplay('user.settings.index'));
        $this->assertFalse(ForumStatsPolicy::shouldDisplay('user.settings.general'));
        $this->assertFalse(ForumStatsPolicy::shouldDisplay('threads.show'));
        $this->assertFalse(ForumStatsPolicy::shouldDisplay('bookmarks.index'));
        $this->assertFalse(ForumStatsPolicy::shouldDisplay('subscriptions.index'));
        $this->assertFalse(ForumStatsPolicy::shouldDisplay('admin.dashboard'));
        $this->assertFalse(ForumStatsPolicy::shouldDisplay(''));
        $this->assertFalse(ForumStatsPolicy::shouldDisplay(null));
    }

    public function testAllowedRoutesList(): void
    {
        $allowed = ForumStatsPolicy::allowedRoutes();
        $this->assertContains('forum.index', $allowed);
        $this->assertContains('categories.index', $allowed);
        $this->assertCount(2, $allowed);
    }
}
