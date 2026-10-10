<?php

declare(strict_types=1);

namespace Tests\Unit\Admin;

use App\Application\Admin\Plugins\PluginAdminService;
use App\Core\Container;
use Framework\Adapter\State\InMemoryExtensionStateStore;
use Framework\Contracts\Extension\ExtensionScope;
use PHPUnit\Framework\TestCase;

final class PluginAdminServiceStatusTest extends TestCase
{
    private InMemoryExtensionStateStore $stateStore;
    private PluginAdminService $service;

    protected function setUp(): void
    {
        $container = new Container();
        Container::setInstance($container);

        $this->stateStore = new InMemoryExtensionStateStore();
        $this->service = new PluginAdminService(
            pluginManager: null,
            stateStore: $this->stateStore
        );
    }

    public function testGetPluginsResolvesDefaultAndCustomState(): void
    {
        $plugins = $this->service->getPlugins();
        self::assertNotEmpty($plugins);

        $forumOverview = null;
        foreach ($plugins as $plugin) {
            if ($plugin['id'] === 'forum_overview') {
                $forumOverview = $plugin;
                break;
            }
        }

        self::assertNotNull($forumOverview);
        self::assertSame('default', $forumOverview['activation_mode']);
        self::assertTrue($forumOverview['is_mutable']);
        self::assertSame('active', $forumOverview['status']);
    }

    public function testDisableAndEnablePluginMutatesStateStore(): void
    {
        $this->service->disablePlugin('forum_overview');

        $snapshot = $this->stateStore->read(ExtensionScope::global());
        $overrides = $snapshot->getOverrides();
        self::assertArrayHasKey('forum_overview', $overrides);
        self::assertFalse($overrides['forum_overview']);

        $disabledPlugin = $this->service->getPlugin('forum_overview');
        self::assertNotNull($disabledPlugin);
        self::assertSame('inactive', $disabledPlugin['status']);

        $this->service->enablePlugin('forum_overview');

        $snapshotAfter = $this->stateStore->read(ExtensionScope::global());
        $overridesAfter = $snapshotAfter->getOverrides();
        self::assertTrue($overridesAfter['forum_overview']);

        $enabledPlugin = $this->service->getPlugin('forum_overview');
        self::assertNotNull($enabledPlugin);
        self::assertSame('active', $enabledPlugin['status']);
    }

    public function testTogglePluginFlipsState(): void
    {
        $plugin = $this->service->getPlugin('forum_overview');
        self::assertNotNull($plugin);
        $initialStatus = $plugin['status'];

        $this->service->togglePlugin('forum_overview');
        $toggled = $this->service->getPlugin('forum_overview');
        self::assertNotNull($toggled);
        self::assertNotSame($initialStatus, $toggled['status']);

        $this->service->togglePlugin('forum_overview');
        $restored = $this->service->getPlugin('forum_overview');
        self::assertNotNull($restored);
        self::assertSame($initialStatus, $restored['status']);
    }
}
