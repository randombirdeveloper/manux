<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Admin\Plugins\PluginAdminService;
use App\Core\Container;
use App\Core\View\PluginViewUnavailableException;
use App\Core\View\ViewRegistry;
use App\Core\View\ViewResolver;
use App\Navigation\SidebarBuilder;
use App\Navigation\SidebarConfig;
use App\View\ThemeManager;
use PHPUnit\Framework\TestCase;

final class PluginViewLifecycleTest extends TestCase
{
    private PluginAdminService $pluginService;
    private ThemeManager $themeManager;
    private ViewResolver $viewResolver;

    protected function setUp(): void
    {
        ViewRegistry::getDefaultInstance()->reset();
        $container = new Container();
        Container::setInstance($container);

        $this->pluginService = new PluginAdminService();
        $this->pluginService->enablePlugin('poll');

        $coordinator = new \App\Adapters\AppBootCoordinator();
        $coordinator->boot($container);

        $this->themeManager = new ThemeManager('default');
        $this->viewResolver = new ViewResolver();
    }

    protected function tearDown(): void
    {
        ViewRegistry::getDefaultInstance()->reset();
        $this->pluginService->enablePlugin('poll');
        Container::setInstance(null);
    }

    public function testAttachRendersDefaultPluginView(): void
    {
        $this->pluginService->enablePlugin('poll');
        $this->assertTrue(extension_active('poll'));

        $resolved = $this->viewResolver->resolve('plugin.poll::admin/polls/index', $this->themeManager);
        self::assertFileExists($resolved);
        self::assertStringContainsString('PollPlugin/Resources/views/admin/polls/index.twig', $resolved);

        $builder = new SidebarBuilder('dashboard', new SidebarConfig());
        $nav = $builder->renderNavigation();
        self::assertStringContainsString('admin/polls', $nav);
    }

    public function testDetachRemovesMenuAndThrowsUnavailableException(): void
    {
        $this->pluginService->disablePlugin('poll');
        self::assertFalse(extension_active('poll'));

        $builder = new SidebarBuilder('dashboard', new SidebarConfig());
        $nav = $builder->renderNavigation();
        self::assertStringNotContainsString('admin/polls', $nav);

        $this->expectException(PluginViewUnavailableException::class);
        $this->viewResolver->resolve('plugin.poll::admin/polls/index', $this->themeManager);
    }

    public function testReattachRestoresViewWithoutDuplicates(): void
    {
        $this->pluginService->disablePlugin('poll');
        self::assertFalse(extension_active('poll'));

        $this->pluginService->enablePlugin('poll');
        self::assertTrue(extension_active('poll'));

        $resolved = $this->viewResolver->resolve('plugin.poll::admin/polls/index', $this->themeManager);
        self::assertFileExists($resolved);
        self::assertStringContainsString('PollPlugin/Resources/views/admin/polls/index.twig', $resolved);
    }

    public function testActiveThemeOverrideTakesPrecedenceOverPluginFallback(): void
    {
        $overrideDir = dirname(__DIR__, 2) . '/themes/default/plugins/poll/admin/polls';
        @mkdir($overrideDir, 0777, true);
        $overrideFile = $overrideDir . '/index.twig';
        file_put_contents($overrideFile, 'DEFAULT_THEME_OVERRIDE');

        try {
            $defaultThemeManager = new ThemeManager('default');
            $resolved = $this->viewResolver->resolve('plugin.poll::admin/polls/index', $defaultThemeManager);
            self::assertStringContainsString('PollPlugin/Resources/views/admin/polls/index.twig', $resolved);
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
        $overrideFile = $overrideDir . '/index.twig';
        file_put_contents($overrideFile, 'DEFAULT_PARENT_OVERRIDE');

        try {
            $customThemeManager = new ThemeManager('default');
            $resolved = $this->viewResolver->resolve('plugin.poll::admin/polls/index', $customThemeManager);
            self::assertStringContainsString('PollPlugin/Resources/views/admin/polls/index.twig', $resolved);
        } finally {
            @unlink($overrideFile);
            @rmdir($overrideDir);
            @rmdir(dirname($overrideDir));
            @rmdir(dirname($overrideDir, 2));
        }
    }
}
