<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins;

use Framework\Contracts\Extension\AbstractExtensionProvider;
use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use PHPUnit\Framework\TestCase;

final class PluginRedesignTest extends TestCase
{
    public function testLegacyPluginContractsAreRemoved(): void
    {
        self::assertFileDoesNotExist(\App\Core\Path::app('Plugins/PluginInterface.php'));
        self::assertFileDoesNotExist(\App\Core\Path::app('Plugins/ConfigurablePluginInterface.php'));
        self::assertFileDoesNotExist(\App\Core\Path::app('Plugins/PluginManifest.php'));
    }

    public function testExtensionProviderBaseClassProvidesSensibleDefaults(): void
    {
        $dummy = new class () extends AbstractExtensionProvider {
        };

        self::assertInstanceOf(ExtensionProviderInterface::class, $dummy);

        $regContext = $this->createMock(RegistrationContext::class);
        $runtimeContext = $this->createMock(RuntimeContext::class);

        $dummy->register($regContext);
        $dummy->boot($runtimeContext);
        self::assertTrue(true);
    }

    public function testExtensionProviderLifecycleAndBoot(): void
    {
        $dummy = new class () extends AbstractExtensionProvider {
            public bool $registered = false;
            public bool $booted = false;

            public function register(RegistrationContext $context): void
            {
                $this->registered = true;
            }

            public function boot(RuntimeContext $context): void
            {
                $this->booted = true;
            }
        };

        $regContext = $this->createMock(RegistrationContext::class);
        $runtimeContext = $this->createMock(RuntimeContext::class);

        $dummy->register($regContext);
        $dummy->boot($runtimeContext);

        self::assertTrue($dummy->registered);
        self::assertTrue($dummy->booted);
    }

    public function testStarterWelcomeBannerDiscoveredAndLoaded(): void
    {
        $sources = (new \App\Adapters\Extension\ExtensionSourceFactory())->createSources();
        $discovery = new \Framework\Engine\ManifestDiscoveryService($sources);
        $manifests = $discovery->discover();

        $welcomeBanner = null;
        foreach ($manifests as $m) {
            if ($m->getId() === 'welcome_banner') {
                $welcomeBanner = $m;
                break;
            }
        }

        self::assertNotNull($welcomeBanner);
        self::assertSame('welcome_banner', $welcomeBanner->getId());
        self::assertSame('Welcome Banner', $welcomeBanner->getName());
        self::assertSame('1.0.0', $welcomeBanner->getVersion());
        self::assertSame('4.0', $welcomeBanner->getContractVersion());
        self::assertSame('Extensions\\Local\\WelcomeBanner\\WelcomeBannerProvider', $welcomeBanner->getProviderClass());
    }
}
