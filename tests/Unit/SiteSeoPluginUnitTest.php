<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Container;
use App\Plugins\SiteSeoPlugin\SiteSeoPlugin;
use PHPUnit\Framework\TestCase;

final class SiteSeoPluginUnitTest extends TestCase
{
    private SiteSeoPlugin $plugin;

    protected function setUp(): void
    {
        $this->plugin = new SiteSeoPlugin();
    }

    public function testMetadataAndLifecycle(): void
    {
        $this->assertSame('site_seo', $this->plugin->getSlug());
        $this->assertSame('1.0.0', $this->plugin->getVersion());
        $this->assertNotEmpty($this->plugin->getName());
        $this->assertNotEmpty($this->plugin->getAuthor());
        $this->assertNotEmpty($this->plugin->getDescription());
        $this->assertCount(1, $this->plugin->getMigrations());

        $container = Container::getInstance();
        $this->plugin->register($container);
        $this->plugin->boot($container);

        $this->assertTrue(SiteSeoPlugin::isAttached());

        $this->plugin->detach();
        $this->assertFalse(SiteSeoPlugin::isAttached());
    }
}
