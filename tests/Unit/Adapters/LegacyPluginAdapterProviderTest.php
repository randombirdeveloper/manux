<?php

declare(strict_types=1);

namespace Tests\Unit\Adapters;

use App\Adapters\LegacyPluginAdapterProvider;
use App\Core\Container;
use App\Plugins\PluginInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use PHPUnit\Framework\TestCase;

final class LegacyPluginAdapterProviderTest extends TestCase
{
    public function testDelegatesRegisterAndBootToUnderlyingPlugin(): void
    {
        $registered = false;
        $booted = false;

        $plugin = new class ($registered, $booted) implements PluginInterface {
            public bool $reg;
            public bool $boot;

            public function __construct(bool &$r, bool &$b)
            {
                $this->reg = &$r;
                $this->boot = &$b;
            }

            public function getName(): string
            {
                return 'test_legacy_plugin';
            }

            public function register(Container $container): void
            {
                $this->reg = true;
            }

            public function boot(Container $container): void
            {
                $this->boot = true;
            }

            public function getMigrations(): array
            {
                return [];
            }
        };

        $adapter = new LegacyPluginAdapterProvider($plugin);
        self::assertSame($plugin, $adapter->getPlugin());

        $regContext = $this->createMock(RegistrationContext::class);
        $adapter->register($regContext);
        self::assertTrue($registered);

        $runtimeContext = $this->createMock(RuntimeContext::class);
        $adapter->boot($runtimeContext);
        self::assertTrue($booted);
    }
}
