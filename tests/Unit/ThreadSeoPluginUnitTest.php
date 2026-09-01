<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Container;
use App\Plugins\ThreadSeoPlugin\ThreadSeoPlugin;
use PHPUnit\Framework\TestCase;

final class ThreadSeoPluginUnitTest extends TestCase
{
    private ThreadSeoPlugin $plugin;

    protected function setUp(): void
    {
        $this->plugin = new ThreadSeoPlugin();
    }

    public function testMetadataAndLifecycle(): void
    {
        $this->assertSame('thread_seo', $this->plugin->getSlug());
        $this->assertSame('1.0.0', $this->plugin->getVersion());
        $this->assertNotEmpty($this->plugin->getName());
        $this->assertNotEmpty($this->plugin->getAuthor());
        $this->assertNotEmpty($this->plugin->getDescription());
        $this->assertCount(2, $this->plugin->getMigrations());

        $container = Container::getInstance();
        $this->plugin->register($container);
        $this->plugin->boot($container);

        $this->assertTrue(ThreadSeoPlugin::isAttached());

        $this->plugin->detach();
        $this->assertFalse(ThreadSeoPlugin::isAttached());
    }
}
