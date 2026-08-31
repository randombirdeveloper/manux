<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Container;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Http\Router;
use App\Plugins\AnnouncementPlugin\AnnouncementPlugin;
use App\Plugins\BadgePlugin\BadgePlugin;
use App\Plugins\PluginManager;
use App\Plugins\PollPlugin\PollPlugin;
use App\Plugins\WebhookPlugin\WebhookPlugin;
use App\View\Theme\ThemeHookEngine;
use PHPUnit\Framework\TestCase;

final class ModularPluginsTest extends TestCase
{
    private Container $container;
    private PluginManager $pluginManager;

    protected function setUp(): void
    {
        $this->container = Container::getInstance();
        $this->pluginManager = new PluginManager($this->container);

        $connection = new Connection(['driver' => 'memory']);
        $em = new EntityManager($connection);
        $runner = new MigrationRunner($connection);
        $runner->runUp();
    }

    public function testPollPluginLifecycleAndHooks(): void
    {
        $poll = new PollPlugin();
        $this->assertSame('poll', $poll->getSlug());
        $this->assertNotEmpty($poll->getName());
        $this->assertNotEmpty($poll->getAuthor());
        $this->assertNotEmpty($poll->getDescription());

        $poll->register($this->container);
        $poll->boot($this->container);

        $this->assertTrue(PollPlugin::isAttached());

        $formHtml = ThemeHookEngine::getInstance()->renderHook('thread_form_poll');
        $this->assertStringContainsString('poll_question', $formHtml);
        $this->assertStringContainsString('poll_options', $formHtml);
        $this->assertStringContainsString('poll_allow_multiple', $formHtml);

        $poll->detach();
        $this->assertFalse(PollPlugin::isAttached());
        $this->assertSame('', ThemeHookEngine::getInstance()->renderHook('thread_form_poll'));
    }

    public function testWebhookPluginLifecycleAndRoutes(): void
    {
        $webhook = new WebhookPlugin();
        $this->assertSame('webhook', $webhook->getSlug());
        $this->assertNotEmpty($webhook->getName());

        $webhook->register($this->container);
        $webhook->boot($this->container);

        $this->assertTrue(WebhookPlugin::isAttached());

        $router = new Router();
        $webhook->registerRoutes($router);
        $routes = $router->getRoutes();
        $this->assertNotEmpty($routes);

        $webhook->detach();
        $this->assertFalse(WebhookPlugin::isAttached());
    }

    public function testBadgePluginLifecycleAndHooks(): void
    {
        $badge = new BadgePlugin();
        $this->assertSame('badge', $badge->getSlug());
        $this->assertNotEmpty($badge->getName());

        $badge->register($this->container);
        $badge->boot($this->container);

        $this->assertTrue(BadgePlugin::isAttached());

        $badges = [
            ['name' => 'Top Contributor', 'icon' => 'fa-solid fa-star', 'color' => '#10B981'],
        ];
        $hookHtml = ThemeHookEngine::getInstance()->renderHook('user_profile_badges', [$badges]);
        $this->assertStringContainsString('Top Contributor', $hookHtml);
        $this->assertStringContainsString('fa-solid fa-star', $hookHtml);

        $badge->detach();
        $this->assertFalse(BadgePlugin::isAttached());
        $this->assertSame('', ThemeHookEngine::getInstance()->renderHook('user_profile_badges', [$badges]));
    }

    public function testAnnouncementPluginLifecycleAndBanner(): void
    {
        $announcement = new AnnouncementPlugin();
        $this->assertSame('announcement', $announcement->getSlug());
        $this->assertNotEmpty($announcement->getName());

        $announcement->register($this->container);
        $announcement->boot($this->container);

        $this->assertTrue(AnnouncementPlugin::isAttached());

        $bannerHtml = ThemeHookEngine::getInstance()->renderHook('site_announcement_banner', ['Maintenance at 22:00 UTC', 'warning']);
        $this->assertStringContainsString('Maintenance at 22:00 UTC', $bannerHtml);
        $this->assertStringContainsString('announcement-banner', $bannerHtml);

        $announcement->detach();
        $this->assertFalse(AnnouncementPlugin::isAttached());
        $this->assertSame('', ThemeHookEngine::getInstance()->renderHook('site_announcement_banner', ['Maintenance at 22:00 UTC']));
    }
}
