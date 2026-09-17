<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Core\Container;
use App\Events\Hook;
use App\Plugins\PluginManager;
use App\View\ShortcodeEngine;
use App\View\TemplateEngine;
use App\View\ThemeManager;
use App\View\WidgetRegion;
\App\Core\FileLoader::requireOnce('plugins/SampleAnnouncement/AnnouncementPlugin.php');
use Plugins\SampleAnnouncement\AnnouncementPlugin;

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
        $manager = new ThemeManager('modern', __DIR__ . '/../../themes');
        self::assertSame('modern', $manager->getActiveTheme());

        $manager->setPreviewTheme('dark_preview');
        self::assertSame('dark_preview', $manager->getActiveTheme());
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

    public function testPluginManagerBootAndHooks(): void
    {
        $container = new Container();
        $pm = new PluginManager($container);

        $plugin = new AnnouncementPlugin();
        $pm->registerPlugin($plugin);
        $pm->bootPlugins();

        self::assertArrayHasKey('sample_announcement', $pm->getLoadedPlugins());

        $parsed = ShortcodeEngine::parse('[[announcement message="Hello Plugin"]]');
        self::assertStringContainsString('Hello Plugin', $parsed);
    }
}
