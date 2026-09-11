<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\View\Components\Forum\ActiveMembersComponent;
use PHPUnit\Framework\TestCase;

class ActiveMembersComponentTest extends TestCase
{
    public function testActiveMembersComponentMetadataAndDefaults(): void
    {
        $comp = new ActiveMembersComponent();
        self::assertSame('active-members', $comp->getName());
        self::assertSame('forum', $comp->getCategory());
        self::assertSame('users', $comp->getIcon());

        $defaults = $comp->getDefaultProps();
        self::assertArrayHasKey('title', $defaults);
        self::assertArrayHasKey('limit', $defaults);
        self::assertArrayHasKey('badge', $defaults);
    }

    public function testActiveMembersComponentRendersWithCustomBadge(): void
    {
        $comp = new ActiveMembersComponent();
        $html = $comp->render([
            'title' => 'Topluluk Üyeleri',
            'badge' => '24 üye',
        ], ['widget_id' => 'test-am']);

        self::assertStringContainsString('Topluluk Üyeleri', $html);
        self::assertStringContainsString("<span class='badge badge--secondary'>24 üye</span>", $html);
        self::assertStringContainsString("panel__collapse-btn", $html);
    }

    public function testActiveMembersComponentRendersPanelActions(): void
    {
        $comp = new ActiveMembersComponent();
        $html = $comp->render([], ['widget_id' => 'test-am-default']);

        self::assertStringContainsString('panel__actions', $html);
        self::assertStringContainsString('data-widget-id=\'active-members\'', $html);
    }
}
