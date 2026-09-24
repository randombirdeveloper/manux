<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Container;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Http\Controllers\Admin\AdminSocialController;
use App\Plugins\PluginManager;
use App\Plugins\SocialMediaPlugin\SocialMediaPlugin;
use App\Settings\SettingsSchemaManager;
use App\View\ShortcodeEngine;
use App\View\Theme\ThemeHookEngine;
use App\View\WidgetRegion;
use PHPUnit\Framework\TestCase;

final class SocialMediaPluginTest extends TestCase
{
    private Container $container;
    private SocialMediaPlugin $plugin;
    private PluginManager $pluginManager;

    protected function setUp(): void
    {
        SettingsSchemaManager::$dbCache = null;
        $this->container = Container::getInstance();
        $this->plugin = new SocialMediaPlugin();
        $this->plugin->detach();
        ThemeHookEngine::getInstance()->clear();
        $this->pluginManager = new PluginManager($this->container);

        $connection = new Connection(['driver' => 'memory']);
        $em = new EntityManager($connection);
        $runner = new MigrationRunner($connection);
        $runner->runUp();

        $settingsManager = new SettingsSchemaManager(new \App\Infrastructure\Persistence\EntityManagerSettingsRepository($em));
        $this->container->instance(SettingsSchemaManager::class, $settingsManager);
        $socialService = new \App\Application\Admin\Social\SocialLinkService($settingsManager);
        $socialService->saveLinks([
            ['id' => 'soc_test_gh', 'platform' => 'github', 'url' => 'https://github.com/forum', 'sort_order' => 1],
            ['id' => 'soc_test_yt', 'platform' => 'youtube', 'url' => 'https://youtube.com/@forum', 'sort_order' => 2],
        ]);
    }

    public function testSocialMediaPluginMetadata(): void
    {
        $this->assertNotEmpty($this->plugin->getName());
        $this->assertSame('social_media', $this->plugin->getSlug());
        $this->assertSame('1.0.0', $this->plugin->getVersion());
        $this->assertNotEmpty($this->plugin->getAuthor());
        $this->assertNotEmpty($this->plugin->getDescription());
        $this->assertSame([], $this->plugin->getMigrations());
    }

    public function testPluginBootAndHookAttachment(): void
    {
        $this->plugin->register($this->container);
        $this->plugin->boot($this->container);

        $this->assertTrue(SocialMediaPlugin::isAttached());

        $hookOutput = ThemeHookEngine::getInstance()->renderHook('footer_social');
        $this->assertStringContainsString('social-links-container', $hookOutput);
        $this->assertStringContainsString('github', $hookOutput);
        $this->assertStringContainsString('https://github.com/forum', $hookOutput);

        $widgetOutput = WidgetRegion::renderRegion('footer_social');
        $this->assertStringContainsString('social-links-container', $widgetOutput);

        $shortcodeOutput = ShortcodeEngine::parse('[[social_links]]');
        $this->assertStringContainsString('social-links-container', $shortcodeOutput);

        $links = social_links();
        $this->assertNotEmpty($links);
    }

    public function testPluginDetachmentSuppressesRendering(): void
    {
        $this->plugin->boot($this->container);
        $this->assertTrue(SocialMediaPlugin::isAttached());

        $this->plugin->detach();
        $this->assertFalse(SocialMediaPlugin::isAttached());

        $rendered = SocialMediaPlugin::render();
        $this->assertSame('', $rendered);

        $links = social_links();
        $this->assertSame([], $links);
    }

    public function testPluginManagerLoadsAndDetachesSocialPlugin(): void
    {
        $this->pluginManager->loadPlugins();
        $loaded = $this->pluginManager->getLoadedPlugins();
        $this->assertNotEmpty($loaded);

        $this->plugin->boot($this->container);
        $this->assertTrue(SocialMediaPlugin::isAttached());

        $this->pluginManager->detachPlugin($this->plugin->getName());
        $this->assertFalse(SocialMediaPlugin::isAttached());
        $this->pluginManager->attachPlugin($this->plugin->getName());
    }
}
