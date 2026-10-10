<?php

declare(strict_types=1);

namespace Tests\Integration\Plugins;

use App\Application\Admin\Roles\PermissionCatalogService;
use App\Core\Container;
use App\Events\Hook;
use App\Plugins\BlogPlugin\BlogPlugin;
use App\Plugins\BlogPlugin\BlogPluginServiceProvider;
use App\Plugins\BlogPlugin\BlogRegistrar;
use App\Security\PermissionRegistry;
use App\View\Components\ComponentRegistry;
use App\View\SlotRegistry;
use Framework\Engine\ExtensionRegistrationContext;
use Framework\Engine\ExtensionRuntimeContext;
use PHPUnit\Framework\TestCase;

final class BlogPluginLifecycleTest extends TestCase
{
    private Container $container;

    protected function setUp(): void
    {
        BlogRegistrar::detachServices();
        $this->container = new Container();
        Container::setInstance($this->container);
    }

    protected function tearDown(): void
    {
        BlogRegistrar::detachServices();
    }

    public function testServiceProviderBootRegistersComponentsSlotsAndPermissions(): void
    {
        $provider = new BlogPluginServiceProvider();
        $pluginDir = dirname(__DIR__, 2) . '/app/Plugins/BlogPlugin';

        $regContext = new ExtensionRegistrationContext($this->container, 'blog', $pluginDir);
        $provider->register($regContext);

        $runtimeContext = new ExtensionRuntimeContext($this->container, 'blog', $pluginDir, 'testing', true);
        $provider->boot($runtimeContext);

        self::assertTrue(BlogRegistrar::isAttached());
        self::assertTrue(ComponentRegistry::getInstance()->has('blog_slider'));
        self::assertTrue(ComponentRegistry::getInstance()->has('blog_search'));
        self::assertTrue(ComponentRegistry::getInstance()->has('blog_categories'));
        self::assertTrue(ComponentRegistry::getInstance()->has('blog_tags'));
        self::assertTrue(ComponentRegistry::getInstance()->has('blog_popular_posts'));

        self::assertTrue(SlotRegistry::hasSlot('layout.home.lead'));
        self::assertTrue(SlotRegistry::hasSlot('header.user_dropdown_items'));

        self::assertArrayHasKey('blog', PermissionCatalogService::getDynamicGroups());
        if (class_exists(PermissionRegistry::class)) {
            self::assertTrue(PermissionRegistry::getInstance()->has('blog.view'));
        }

        $items = Hook::applyFilters('forum.navigation.contents', [], ['locale' => 'tr']);
        self::assertNotEmpty($items);
        $keys = array_column($items, 'key');
        self::assertContains('blog', $keys);
    }

    public function testBootIsIdempotent(): void
    {
        $provider = new BlogPluginServiceProvider();
        $pluginDir = dirname(__DIR__, 2) . '/app/Plugins/BlogPlugin';

        $regContext = new ExtensionRegistrationContext($this->container, 'blog', $pluginDir);
        $provider->register($regContext);

        $runtimeContext = new ExtensionRuntimeContext($this->container, 'blog', $pluginDir, 'testing', true);
        $provider->boot($runtimeContext);
        $provider->boot($runtimeContext);

        $legacyPlugin = new BlogPlugin();
        $legacyPlugin->boot($this->container);

        self::assertTrue(BlogRegistrar::isAttached());
        self::assertTrue(ComponentRegistry::getInstance()->has('blog_slider'));
    }

    public function testDetachCleansUpRegistrations(): void
    {
        $provider = new BlogPluginServiceProvider();
        $pluginDir = dirname(__DIR__, 2) . '/app/Plugins/BlogPlugin';

        $regContext = new ExtensionRegistrationContext($this->container, 'blog', $pluginDir);
        $provider->register($regContext);

        $runtimeContext = new ExtensionRuntimeContext($this->container, 'blog', $pluginDir, 'testing', true);
        $provider->boot($runtimeContext);

        self::assertTrue(BlogRegistrar::isAttached());

        BlogRegistrar::detachServices();

        self::assertFalse(BlogRegistrar::isAttached());
        self::assertFalse(ComponentRegistry::getInstance()->has('blog_slider'));
        self::assertArrayNotHasKey('blog', PermissionCatalogService::getDynamicGroups());
    }
}
