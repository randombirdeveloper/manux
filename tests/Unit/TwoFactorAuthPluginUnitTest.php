<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Container;
use App\Plugins\TwoFactorAuthPlugin\TwoFactorAuthPlugin;
use PHPUnit\Framework\TestCase;

final class TwoFactorAuthPluginUnitTest extends TestCase
{
    private TwoFactorAuthPlugin $plugin;

    protected function setUp(): void
    {
        $this->plugin = new TwoFactorAuthPlugin();
    }

    public function testMetadataAndLifecycle(): void
    {
        $this->assertSame('two_factor_auth', $this->plugin->getSlug());
        $this->assertSame('1.0.0', $this->plugin->getVersion());
        $this->assertNotEmpty($this->plugin->getName());
        $this->assertNotEmpty($this->plugin->getAuthor());
        $this->assertNotEmpty($this->plugin->getDescription());
        $this->assertCount(1, $this->plugin->getMigrations());

        $container = Container::getInstance();
        $this->plugin->register($container);
        $this->plugin->boot($container);

        $this->assertTrue(TwoFactorAuthPlugin::isAttached());

        $this->plugin->detach();
        $this->assertFalse(TwoFactorAuthPlugin::isAttached());
    }
}
