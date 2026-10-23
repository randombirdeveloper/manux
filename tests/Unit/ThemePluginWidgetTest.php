<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Container;
use App\Events\Hook;
use App\View\ShortcodeEngine;
use App\View\TemplateEngine;
use App\View\ThemeManager;
use App\View\WidgetRegion;

class ThemePluginWidgetTest extends TestCase
{
    public function setUp(): void
    {
        Hook::clearHooks();
        ShortcodeEngine::clear();
        WidgetRegion::clear();
    }

    public function testThemeManagerResolutionAndPreview(): void
    {
        $manager = new ThemeManager('default', __DIR__ . '/../../themes');
        self::assertSame('default', $manager->getActiveTheme());

        $manager->setPreviewTheme('default');
        self::assertSame('default', $manager->getActiveTheme());
    }

    public function testShortcodeEngineParsing(): void
    {
        ShortcodeEngine::register('widget:banner', function ($params) {
            $text = $params['text'] ?? 'Default Banner';
            return "<div>Banner: {$text}</div>";
        });

        $html = ShortcodeEngine::parse('Welcome [[widget:banner text="Special Offer"]]');

        self::assertStringContainsString('Banner: Special Offer', $html);
    }

    public function testWidgetRegionRendering(): void
    {
        WidgetRegion::registerWidget('sidebar', function () {
            return '<div class="widget">Top Users</div>';
        });

        $rendered = WidgetRegion::renderRegion('sidebar');
        self::assertStringContainsString('Top Users', $rendered);
    }
}
