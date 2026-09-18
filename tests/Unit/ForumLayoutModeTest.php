<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\ValueObjects\ForumLayoutContext;
use App\Domain\ValueObjects\ForumLayoutMode;
use PHPUnit\Framework\TestCase;

final class ForumLayoutModeTest extends TestCase
{
    public function testForumLayoutModeEnumBehaviors(): void
    {
        $classic = ForumLayoutMode::Classic;
        $sidebar = ForumLayoutMode::Sidebar;

        $this->assertTrue($classic->isClassic());
        $this->assertFalse($classic->isSidebar());
        $this->assertTrue($sidebar->isSidebar());
        $this->assertFalse($sidebar->isClassic());

        $this->assertSame(ForumLayoutMode::Classic, ForumLayoutMode::fromOrDefault('classic'));
        $this->assertSame(ForumLayoutMode::Sidebar, ForumLayoutMode::fromOrDefault('sidebar'));
        $this->assertSame(ForumLayoutMode::Classic, ForumLayoutMode::fromOrDefault('  CLASSIC  '));
        $this->assertSame(ForumLayoutMode::Sidebar, ForumLayoutMode::fromOrDefault('  SIDEBAR  '));
        $this->assertSame(ForumLayoutMode::Classic, ForumLayoutMode::fromOrDefault('invalid'));
        $this->assertSame(ForumLayoutMode::Sidebar, ForumLayoutMode::fromOrDefault('header', ForumLayoutMode::Sidebar));
        $this->assertSame(ForumLayoutMode::Classic, ForumLayoutMode::fromOrDefault('<script>alert(1)</script>'));
        $this->assertSame(ForumLayoutMode::Classic, ForumLayoutMode::fromOrDefault('../../../etc/passwd'));
        $this->assertSame(ForumLayoutMode::Sidebar, ForumLayoutMode::fromOrDefault(null, ForumLayoutMode::Sidebar));
    }

    public function testForumLayoutContextImmutability(): void
    {
        $context = new ForumLayoutContext('tenant_1', 'default', ForumLayoutMode::Classic, 1);

        $this->assertSame('tenant_1', $context->tenantId);
        $this->assertSame('default', $context->themeName);
        $this->assertTrue($context->isClassic());
        $this->assertFalse($context->isSidebar());
        $this->assertSame(1, $context->version);

        $withSidebar = $context->withMode(ForumLayoutMode::Sidebar);
        $this->assertTrue($withSidebar->isSidebar());
        $this->assertFalse($withSidebar->isClassic());
        $this->assertSame($context->tenantId, $withSidebar->tenantId);

        $withVersion = $context->withVersion(2);
        $this->assertSame(2, $withVersion->version);
    }
}
