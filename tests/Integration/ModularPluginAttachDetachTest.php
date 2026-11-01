<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Admin\Plugins\PluginAdminService;
use App\Application\Services\ContentAccessService;
use App\Application\Services\ForumNavigationProvider;
use App\Core\Container;
use App\Domain\Entities\User;
use App\Domain\Repositories\ThreadAdultContentRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Infrastructure\Services\DefaultSpotlightSearchProvider;
use App\View\SlotRegistry;
use PHPUnit\Framework\TestCase;

final class ModularPluginAttachDetachTest extends TestCase
{
    private Container $container;
    private PluginAdminService $pluginService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->container = new Container();
        Container::setInstance($this->container);

        $stateRepo = new \Framework\Adapter\State\InMemoryExtensionStateStore([
            'blog' => true,
            'discovery_feed' => true,
            'adult_content' => true,
            'poll' => true,
            'announcement' => true,
        ]);
        $this->container->instance(\Framework\Contracts\Extension\ExtensionStateRepositoryInterface::class, $stateRepo);

        $coordinator = new \App\Adapters\AppBootCoordinator(stateRepository: $stateRepo);
        $coordinator->boot($this->container);

        $this->pluginService = new PluginAdminService(stateStore: $stateRepo);
    }

    protected function tearDown(): void
    {
        Container::setInstance(null);
        parent::tearDown();
    }

    public function testHeaderDropdownSlotReturnsContentWhenBlogAttachedAndEmptyWhenDetached(): void
    {
        $this->pluginService->enablePlugin('blog');

        $context = [
            'is_admin' => true,
            'locale' => 'tr',
            'mobile' => false,
        ];

        $renderedActive = SlotRegistry::render('header.user_dropdown_items', $context);
        self::assertNotEmpty($renderedActive);
        self::assertStringContainsString('blog/', $renderedActive);

        $this->pluginService->disablePlugin('blog');

        $renderedDetached = SlotRegistry::render('header.user_dropdown_items', $context);
        self::assertSame('', $renderedDetached);

        $this->pluginService->enablePlugin('blog');
    }

    public function testForumNavigationFiltersContributeWhenAttachedAndDisappearWhenDetached(): void
    {
        $this->pluginService->enablePlugin('discovery_feed');
        $this->pluginService->enablePlugin('blog');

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

        $this->pluginService->disablePlugin('discovery_feed');
        $this->pluginService->disablePlugin('blog');

        $navProvider->clearCache();
        $menuDetached = $navProvider->getMenuData(1, 'default', 'tr');

        $exploreKeysDetached = array_column($menuDetached['explore_links'], 'key');
        $contentKeysDetached = array_column($menuDetached['content_links'], 'key');

        self::assertNotContains('discovery_feed', $exploreKeysDetached);
        self::assertNotContains('blog', $contentKeysDetached);

        $this->pluginService->enablePlugin('discovery_feed');
        $this->pluginService->enablePlugin('blog');
    }

    public function testContentAccessGuardRespondsToPluginAttachAndDetach(): void
    {
        $adultRepo = $this->createMock(ThreadAdultContentRepositoryInterface::class);
        $adultRepo->method('isAdult')->willReturn(true);

        $user = new User(['id' => 10, 'birthday' => '1990-01-01']);
        $users = $this->createMock(UserRepositoryInterface::class);
        $users->method('find')->with(10)->willReturn($user);

        $service = new ContentAccessService($adultRepo, $users);

        $this->pluginService->enablePlugin('adult_content');
        self::assertNull($service->getAccessDenialReason(10, 1));
        self::assertTrue($service->canAccessThread(10, 1));

        $this->pluginService->disablePlugin('adult_content');
        self::assertSame('plugin_disabled', $service->getAccessDenialReason(10, 1));
        self::assertFalse($service->canAccessThread(10, 1));

        $this->pluginService->enablePlugin('adult_content');
    }

    public function testSpotlightToolsContributedWhenAttachedAndRemovedWhenDetached(): void
    {
        $this->pluginService->enablePlugin('poll');
        $this->pluginService->enablePlugin('announcement');

        $provider = new DefaultSpotlightSearchProvider();
        $activeTools = $provider->search('');
        $activeUrls = array_column($activeTools, 'url');

        self::assertContains(route('admin.polls'), $activeUrls);
        self::assertContains(route('admin.announcements'), $activeUrls);

        $this->pluginService->disablePlugin('poll');
        $this->pluginService->disablePlugin('announcement');

        $detachedTools = $provider->search('');
        $detachedUrls = array_column($detachedTools, 'url');

        self::assertNotContains(route('admin.polls'), $detachedUrls);
        self::assertNotContains(route('admin.announcements'), $detachedUrls);

        $this->pluginService->enablePlugin('poll');
        $this->pluginService->enablePlugin('announcement');
    }
}
