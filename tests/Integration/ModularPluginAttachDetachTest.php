<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Services\ContentAccessService;
use App\Application\Services\ForumNavigationProvider;
use App\Core\Container;
use App\Domain\Entities\User;
use App\Domain\Repositories\ThreadAdultContentRepositoryInterface;
use App\Domain\Repositories\UserRepositoryInterface;
use App\Infrastructure\Services\DefaultSpotlightSearchProvider;
use App\Plugins\AdultContentPlugin\AdultContentPlugin;
use App\Plugins\BlogPlugin\BlogPlugin;
use App\Plugins\DiscoveryFeedPlugin\DiscoveryFeedPlugin;
use App\Plugins\PluginManager;
use App\View\SlotRegistry;
use PHPUnit\Framework\TestCase;

final class ModularPluginAttachDetachTest extends TestCase
{
    private Container $container;
    private PluginManager $pluginManager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->container = new Container();
        Container::setInstance($this->container);

        $providers = \App\Core\FileLoader::load('config.providers');
        foreach ($providers as $providerClass) {
            $provider = new $providerClass($this->container);
            $provider->register();
            $provider->boot();
        }

        $this->pluginManager = new PluginManager($this->container);
        $this->pluginManager->reset();

        $this->container->singleton(PluginManager::class, fn(): PluginManager => $this->pluginManager);
    }

    protected function tearDown(): void
    {
        $this->pluginManager->reset();
        parent::tearDown();
    }

    public function testHeaderDropdownSlotReturnsContentWhenBlogAttachedAndEmptyWhenDetached(): void
    {
        $this->pluginManager->loadPlugins();
        $this->pluginManager->bootPlugins();

        $context = [
            'is_admin' => true,
            'locale' => 'tr',
            'mobile' => false,
        ];

        $renderedActive = SlotRegistry::render('header.user_dropdown_items', $context);
        self::assertNotEmpty($renderedActive);
        self::assertStringContainsString('blog/', $renderedActive);

        $this->pluginManager->detachPlugin('blog');

        $renderedDetached = SlotRegistry::render('header.user_dropdown_items', $context);
        self::assertSame('', $renderedDetached);
    }

    public function testForumNavigationFiltersContributeWhenAttachedAndDisappearWhenDetached(): void
    {
        $this->pluginManager->loadPlugins();
        $this->pluginManager->bootPlugins();

        $navProvider = new ForumNavigationProvider();
        $menuActive = $navProvider->getMenuData(1, 'default', 'tr');

        $exploreKeysActive = array_column($menuActive['explore_links'], 'key');
        $contentKeysActive = array_column($menuActive['content_links'], 'key');

        self::assertContains('discovery_feed', $exploreKeysActive);
        self::assertContains('blog', $contentKeysActive);

        $discoveryLink = null;
        foreach ($menuActive['explore_links'] as $link) {
            if (($link['key'] ?? null) === 'discovery_feed') {
                $discoveryLink = $link;
                break;
            }
        }

        self::assertIsArray($discoveryLink);
        self::assertSame(route('discovery.index', [], 'tr'), $discoveryLink['url']);
        self::assertNotSame(route('feed.index', [], 'tr'), $discoveryLink['url']);

        $this->pluginManager->detachPlugin('discovery_feed');
        $this->pluginManager->detachPlugin('blog');

        $navProvider->clearCache();
        $menuDetached = $navProvider->getMenuData(1, 'default', 'tr');

        $exploreKeysDetached = array_column($menuDetached['explore_links'], 'key');
        $contentKeysDetached = array_column($menuDetached['content_links'], 'key');

        self::assertNotContains('discovery_feed', $exploreKeysDetached);
        self::assertNotContains('blog', $contentKeysDetached);
    }

    public function testContentAccessGuardRespondsToPluginAttachAndDetach(): void
    {
        $adultRepo = $this->createMock(ThreadAdultContentRepositoryInterface::class);
        $adultRepo->method('isAdult')->willReturn(true);

        $user = new User(['id' => 10, 'birthday' => '1990-01-01']);
        $users = $this->createMock(UserRepositoryInterface::class);
        $users->method('find')->with(10)->willReturn($user);

        $service = new ContentAccessService($adultRepo, $users);

        $this->pluginManager->enablePlugin('adult_content');
        self::assertNull($service->getAccessDenialReason(10, 1));
        self::assertTrue($service->canAccessThread(10, 1));

        $this->pluginManager->detachPlugin('adult_content');
        self::assertSame('plugin_disabled', $service->getAccessDenialReason(10, 1));
        self::assertFalse($service->canAccessThread(10, 1));
    }

    public function testSpotlightToolsContributedWhenAttachedAndRemovedWhenDetached(): void
    {
        $this->pluginManager->loadPlugins();
        $this->pluginManager->bootPlugins();

        $provider = new DefaultSpotlightSearchProvider();
        $activeTools = $provider->search('');
        $activeUrls = array_column($activeTools, 'url');

        self::assertContains(route('admin.polls'), $activeUrls);
        self::assertContains(route('admin.announcements'), $activeUrls);

        $this->pluginManager->detachPlugin('poll');
        $this->pluginManager->detachPlugin('announcement');

        $detachedTools = $provider->search('');
        $detachedUrls = array_column($detachedTools, 'url');

        self::assertNotContains(route('admin.polls'), $detachedUrls);
        self::assertNotContains(route('admin.announcements'), $detachedUrls);
    }
}
