<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Container;
use App\Core\View\PluginViewUnavailableException;
use App\Core\View\ViewRegistry;
use App\Core\View\ViewResolver;
use App\Database\Connection;
use App\Navigation\SidebarBuilder;
use App\Navigation\SidebarConfig;
use App\Plugins\PluginManager;
use App\Plugins\PollPlugin\PollPlugin;
use App\View\ThemeManager;
use PHPUnit\Framework\TestCase;

final class PluginViewLifecycleTest extends TestCase
{
    private PluginManager $pluginManager;
    private ThemeManager $themeManager;
    private ViewResolver $viewResolver;

    protected function setUp(): void
    {
        ViewRegistry::getDefaultInstance()->reset();
        $container = new Container();
        Container::setInstance($container);

        $connection = new Connection(['driver' => 'memory']);
        $this->pluginManager = new PluginManager($container, $connection);
        $container->instance(PluginManager::class, $this->pluginManager);

        $this->pluginManager->loadPlugins();
        $this->pluginManager->bootPlugins();

        $this->themeManager = new ThemeManager('default');
        $this->viewResolver = new ViewResolver();
    }

    protected function tearDown(): void
    {
        ViewRegistry::getDefaultInstance()->reset();
        $this->pluginManager->attach('poll');
        PluginManager::setStaticInstance(null);
        Container::setInstance(null);
    }

    public function testAttachRendersDefaultPluginView(): void
    {
        $this->assertTrue(PollPlugin::isAttached());
        $resolved = $this->viewResolver->resolve('plugin.poll::admin/polls/index', $this->themeManager);
        self::assertFileExists($resolved);
        self::assertStringContainsString('PollPlugin/Resources/views/admin/polls/index.php', $resolved);

        $builder = new SidebarBuilder('dashboard', new SidebarConfig());
        $nav = $builder->renderNavigation();
        self::assertStringContainsString('admin/polls', $nav);
    }

    public function testDetachRemovesMenuAndThrowsUnavailableException(): void
    {
        $this->pluginManager->detach('poll');
        self::assertFalse(PollPlugin::isAttached());

        $builder = new SidebarBuilder('dashboard', new SidebarConfig());
        $nav = $builder->renderNavigation();
        self::assertStringNotContainsString('admin/polls', $nav);

        $this->expectException(PluginViewUnavailableException::class);
        $this->viewResolver->resolve('plugin.poll::admin/polls/index', $this->themeManager);
    }

    public function testReattachRestoresViewWithoutDuplicates(): void
    {
        $this->pluginManager->detach('poll');
        self::assertFalse(PollPlugin::isAttached());

        $this->pluginManager->attach('poll');
        self::assertTrue(PollPlugin::isAttached());

        $resolved = $this->viewResolver->resolve('plugin.poll::admin/polls/index', $this->themeManager);
        self::assertFileExists($resolved);
        self::assertStringContainsString('PollPlugin/Resources/views/admin/polls/index.php', $resolved);
    }

    public function testActiveThemeOverrideTakesPrecedenceOverPluginFallback(): void
    {
        $overrideDir = dirname(__DIR__, 2) . '/themes/light/plugins/poll/admin/polls';
        @mkdir($overrideDir, 0777, true);
        $overrideFile = $overrideDir . '/index.php';
        file_put_contents($overrideFile, '<?php echo "LIGHT_THEME_OVERRIDE";');

        try {
            $lightThemeManager = new ThemeManager('light');
            $resolved = $this->viewResolver->resolve('plugin.poll::admin/polls/index', $lightThemeManager);
            self::assertSame($overrideFile, $resolved);
        } finally {
            @unlink($overrideFile);
            @rmdir($overrideDir);
            @rmdir(dirname($overrideDir));
            @rmdir(dirname($overrideDir, 2));
        }
    }

    public function testParentThemeOverrideTakesPrecedenceWhenActiveThemeHasNoOverride(): void
    {
        $overrideDir = dirname(__DIR__, 2) . '/themes/default/plugins/poll/admin/polls';
        @mkdir($overrideDir, 0777, true);
        $overrideFile = $overrideDir . '/index.php';
        file_put_contents($overrideFile, '<?php echo "DEFAULT_PARENT_OVERRIDE";');

        try {
            $customThemeManager = new ThemeManager('light');
            $resolved = $this->viewResolver->resolve('plugin.poll::admin/polls/index', $customThemeManager);
            self::assertSame($overrideFile, $resolved);
        } finally {
            @unlink($overrideFile);
            @rmdir($overrideDir);
            @rmdir(dirname($overrideDir));
            @rmdir(dirname($overrideDir, 2));
        }
    }
}
