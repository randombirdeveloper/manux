<?php

declare(strict_types=1);

namespace Tests\Contract;

use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use Framework\Container\Container;
use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RouteContributorInterface;
use Framework\Contracts\Extension\RuntimeContext;
use Framework\Engine\ContributionAggregator;
use Framework\Engine\ExtensionRegistrationContext;
use Framework\Engine\ExtensionRuntimeContext;
use Framework\Engine\NativeProviderFactory;
use PHPUnit\Framework\TestCase;

class SampleNativeProvider implements ExtensionProviderInterface, RouteContributorInterface
{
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

    public function routes(): iterable
    {
        return [
            ['method' => 'GET', 'path' => '/native-test', 'handler' => 'handler'],
        ];
    }
}

class SampleFeatureProvider implements FeatureProviderInterface
{
    public bool $registered = false;
    public bool $booted = false;

    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('sample_feature', FeatureType::MODULE, self::class, 10);
    }

    public function register(RegistrationContext $context): void
    {
        $this->registered = true;
    }

    public function boot(RuntimeContext $context): void
    {
        $this->booted = true;
    }

    public function routes(): array
    {
        return [
            ['method' => 'POST', 'path' => '/feature-test', 'handler' => 'featureHandler'],
        ];
    }

    public function translations(): array
    {
        return [];
    }

    public function middlewares(): array
    {
        return [];
    }

    public function views(): array
    {
        return [];
    }
}

final class ProviderContractTest extends TestCase
{
    public function testNativeProviderFactoryCreatesAndExecutes(): void
    {
        $factory = new NativeProviderFactory();
        self::assertTrue($factory->supports(SampleNativeProvider::class));
        self::assertTrue($factory->supports(SampleFeatureProvider::class));

        $container = new Container();
        $provider = $factory->create(SampleNativeProvider::class, $container);
        self::assertInstanceOf(SampleNativeProvider::class, $provider);

        $regContext = new ExtensionRegistrationContext($container, 'sample_native', __DIR__);
        $runContext = new ExtensionRuntimeContext($container, 'sample_native', __DIR__);

        $provider->register($regContext);
        $provider->boot($runContext);

        self::assertTrue($provider->registered);
        self::assertTrue($provider->booted);
    }

    public function testFeatureProviderNativelyExecutes(): void
    {
        $factory = new NativeProviderFactory();
        $container = new Container();
        $provider = $factory->create(SampleFeatureProvider::class, $container);
        self::assertInstanceOf(ExtensionProviderInterface::class, $provider);

        $regContext = new ExtensionRegistrationContext($container, 'sample_feature', __DIR__);
        $runContext = new ExtensionRuntimeContext($container, 'sample_feature', __DIR__);

        $provider->register($regContext);
        $provider->boot($runContext);

        self::assertTrue($provider->registered);
        self::assertTrue($provider->booted);

        $routes = iterator_to_array($provider->routes());
        self::assertCount(1, $routes);
        self::assertSame('/feature-test', $routes[0]['path']);
    }

    public function testContributionAggregatorCollectsFromNativeProvider(): void
    {
        $aggregator = new ContributionAggregator();
        $provider = new SampleFeatureProvider();

        $aggregator->collect('feature_ext', $provider);

        $allRoutes = $aggregator->getAllRoutes();
        self::assertCount(1, $allRoutes);
        self::assertSame('/feature-test', $allRoutes[0]['path']);
    }
}
