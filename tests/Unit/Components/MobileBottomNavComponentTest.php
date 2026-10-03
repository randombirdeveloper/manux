<?php

declare(strict_types=1);

namespace Tests\Unit\Components;

use App\View\Components\Forum\MobileBottomNavComponent;
use PHPUnit\Framework\TestCase;

final class MobileBottomNavComponentTest extends TestCase
{
    public function testMetadataAndDefaults(): void
    {
        $comp = new MobileBottomNavComponent();
        $this->assertSame('mobile-bottom-nav', $comp->getName());
        $this->assertSame('forum', $comp->getCategory());
        $this->assertSame('mobile-screen', $comp->getIcon());
        $this->assertIsArray($comp->getDefaultProps());
        $this->assertIsArray($comp->getEditableProps());
    }

    public function testRenderOutputsNavigationItems(): void
    {
        $comp = new MobileBottomNavComponent();
        $html = $comp->render([
            'active_tab' => 'categories',
            'unread_notifications_count' => 3,
            'unread_messages_count' => 1,
        ]);

        $this->assertStringContainsString('mobile-bottom-bar', $html);
        $this->assertStringContainsString('mobile-nav-item--active', $html);
        $this->assertStringContainsString('mobile-nav-badge', $html);
        $this->assertStringContainsString('3', $html);
    }
}
