<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Container;
use App\Plugins\SocialMediaPlugin\SocialMediaPlugin;
use App\Plugins\SocialMediaPlugin\SocialMediaPluginServiceProvider;
use Framework\Contracts\Extension\RuntimeContext;
use PHPUnit\Framework\TestCase;

final class SocialMediaPluginTest extends TestCase
{
    private SocialMediaPlugin $plugin;

    protected function setUp(): void
    {
        $this->plugin = new SocialMediaPlugin();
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

    public function testPluginAttachmentState(): void
    {
        $container = Container::getInstance();
        $this->plugin->register($container);
        $this->plugin->boot($container);

        $this->assertTrue(SocialMediaPlugin::isAttached());

        $this->plugin->detach();
        $this->assertFalse(SocialMediaPlugin::isAttached());
        $this->assertSame('', SocialMediaPlugin::render());
    }

    public function testFeatureProviderAttachesPluginDuringBoot(): void
    {
        $this->plugin->detach();

        $provider = new SocialMediaPluginServiceProvider();
        $provider->boot($this->createMock(RuntimeContext::class));

        $this->assertTrue(SocialMediaPlugin::isAttached());
    }
}
