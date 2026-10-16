<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins\Pwa;

use App\Core\Container;
use App\Plugins\PwaPlugin\PwaPlugin;
use App\Plugins\PwaPlugin\PwaPluginServiceProvider;
use Framework\Contracts\Extension\ExtensionProviderInterface;
use PHPUnit\Framework\TestCase;

final class PwaPluginTest extends TestCase
{
    private PwaPlugin $plugin;
    private Container $container;

    protected function setUp(): void
    {
        $this->plugin = new PwaPlugin();
        $this->container = Container::getInstance();
    }

    protected function tearDown(): void
    {
        $this->plugin->detach();
    }

    public function testManifestProviderImplementsExtensionProviderInterface(): void
    {
        self::assertInstanceOf(ExtensionProviderInterface::class, new PwaPluginServiceProvider());
    }

    public function testPluginMetadata(): void
    {
        self::assertSame('pwa', $this->plugin->getSlug());
        self::assertSame('1.0.0', $this->plugin->getVersion());
        self::assertNotEmpty($this->plugin->getName());
        self::assertNotEmpty($this->plugin->getAuthor());
        self::assertNotEmpty($this->plugin->getDescription());
    }

    public function testPluginLifecycleAndAttachedState(): void
    {
        $this->plugin->detach();
        self::assertFalse(PwaPlugin::isAttached());

        $this->plugin->boot($this->container);
        self::assertTrue(PwaPlugin::isAttached());

        $this->plugin->detach();
        self::assertFalse(PwaPlugin::isAttached());
    }

    public function testPluginRegisterAndMigrationsSafety(): void
    {
        $this->plugin->register($this->container);
        self::assertSame([], $this->plugin->getMigrations());
    }
}
