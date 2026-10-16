<?php

declare(strict_types=1);

namespace Tests\Integration\Plugins\BlogPlugin;

use App\Application\Admin\Plugins\PluginAdminService;
use App\Application\Admin\Roles\PermissionCatalogService;
use App\Application\Services\ForumNavigationProvider;
use App\View\SlotRegistry;
use PHPUnit\Framework\TestCase;

final class BlogPluginLifecycleTest extends TestCase
{
    private PluginAdminService $pluginService;

    protected function setUp(): void
    {
        $container = \App\Core\Container::getInstance() ?? new \App\Core\Container();
        \App\Core\Container::setInstance($container);

        $this->pluginService = new PluginAdminService();
        $this->pluginService->enablePlugin('blog');

        $coordinator = new \App\Adapters\AppBootCoordinator();
        $coordinator->boot($container);
    }

    protected function tearDown(): void
    {
        $this->pluginService->enablePlugin('blog');
        \App\Core\Container::setInstance(null);
    }

    public function testBlogPluginIsAttachedByDefault(): void
    {
        self::assertTrue(extension_active('blog'));
    }

    public function testDynamicPermissionsRegisteredWhenAttached(): void
    {
        $groups = PermissionCatalogService::getDynamicGroups();
        self::assertArrayHasKey('blog', $groups);
    }

    public function testSlotRegistryContainsBlogSliderWhenAttached(): void
    {
        $slots = SlotRegistry::getSlots();
        self::assertArrayHasKey('layout.home.lead', $slots);
    }

    public function testNavigationProviderContainsBlogWhenAttached(): void
    {
        $navProvider = app(ForumNavigationProvider::class);
        $menu = $navProvider->getMenuData();

        $hasBlog = false;
        foreach ($menu['content_links'] ?? [] as $item) {
            if (($item['key'] ?? '') === 'blog') {
                $hasBlog = true;
                break;
            }
        }

        self::assertTrue($hasBlog);
    }

    public function testDetachingBlogPluginSuppressesMenusAndDynamicState(): void
    {
        $this->pluginService->disablePlugin('blog');
        self::assertFalse(extension_active('blog'));

        $navProvider = app(ForumNavigationProvider::class);
        $menu = $navProvider->getMenuData();

        $hasBlog = false;
        foreach ($menu['content_links'] ?? [] as $item) {
            if (($item['key'] ?? '') === 'blog') {
                $hasBlog = true;
                break;
            }
        }
        self::assertFalse($hasBlog);

        $this->pluginService->enablePlugin('blog');
        self::assertTrue(extension_active('blog'));
    }
}
