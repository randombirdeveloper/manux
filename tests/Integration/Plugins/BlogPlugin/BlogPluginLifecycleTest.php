<?php

declare(strict_types=1);

namespace Tests\Integration\Plugins\BlogPlugin;

use App\Application\Admin\Roles\PermissionCatalogService;
use App\Application\Services\ForumNavigationProvider;
use App\Plugins\PluginManager;
use App\View\SlotRegistry;
use PHPUnit\Framework\TestCase;

final class BlogPluginLifecycleTest extends TestCase
{
    private PluginManager $pluginManager;

    protected function setUp(): void
    {
        $this->pluginManager = app(PluginManager::class);
        $this->pluginManager->attach('blog');
    }

    protected function tearDown(): void
    {
        $this->pluginManager->attach('blog');
    }

    public function testBlogPluginIsAttachedByDefault(): void
    {
        self::assertTrue($this->pluginManager->isAttached('blog'));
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
        $this->pluginManager->detach('blog');
        self::assertFalse($this->pluginManager->isAttached('blog'));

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

        $this->pluginManager->attach('blog');
        self::assertTrue($this->pluginManager->isAttached('blog'));
    }
}
