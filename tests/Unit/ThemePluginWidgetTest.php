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
require_once __DIR__ . '/../../plugins/sample_announcement/AnnouncementPlugin.php';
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
        if ($manager->getActiveTheme() !== 'modern') {
            throw new \Exception('ThemeManager failed to return active theme');
        }

        $manager->setPreviewTheme('dark_preview');
        if ($manager->getActiveTheme() !== 'dark_preview') {
            throw new \Exception('ThemeManager failed to apply preview theme override');
        }
    }

    public function testShortcodeEngineParsing(): void
    {
        ShortcodeEngine::register('widget:banner', function ($params) {
            $text = $params['text'] ?? 'Default Banner';
            return "<div>Banner: {$text}</div>";
        });

        $html = ShortcodeEngine::parse('Welcome [[widget:banner text="Special Offer"]]');

        if (!str_contains($html, 'Banner: Special Offer')) {
            throw new \Exception('ShortcodeEngine failed to parse shortcode attributes');
        }
    }

    public function testWidgetRegionRendering(): void
    {
        WidgetRegion::registerWidget('sidebar', function () {
            return '<div class="widget">Top Users</div>';
        });

        $rendered = WidgetRegion::renderRegion('sidebar');
        if (!str_contains($rendered, 'Top Users')) {
            throw new \Exception('WidgetRegion failed to render registered widget');
        }
    }

    public function testPluginManagerBootAndHooks(): void
    {
        $container = new Container();
        $pm = new PluginManager($container);

        $plugin = new AnnouncementPlugin();
        $pm->registerPlugin($plugin);
        $pm->bootPlugins();

        if (!isset($pm->getLoadedPlugins()['sample_announcement'])) {
            throw new \Exception('PluginManager failed to register and load plugin');
        }

        $parsed = ShortcodeEngine::parse('[[announcement message="Hello Plugin"]]');
        if (!str_contains($parsed, 'Hello Plugin')) {
            throw new \Exception('Plugin failed to register shortcode in boot()');
        }
    }
}
