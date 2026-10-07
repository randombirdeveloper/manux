<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Container;
use Exception;

class DummyDependency
{
    public string $name = 'dependency';
}

class DummyService
{
    public DummyDependency $dependency;

    public function __construct(DummyDependency $dependency)
    {
        $this->dependency = $dependency;
    }
}

interface DummyInterface
{
}
class DummyImplementation implements DummyInterface
{
}

class DummyDeferredProvider implements \App\Core\DeferredServiceProviderInterface
{
    public static bool $registered = false;

    public function provides(): array
    {
        return ['deferred_service'];
    }

    public function register(Container $container): void
    {
        self::$registered = true;
        $container->bind('deferred_service', static fn (): DummyDependency => new DummyDependency());
    }
}

class ContainerTest extends TestCase
{
    private Container $container;

    public function setUp(): void
    {
        $this->container = new Container();
        DummyDeferredProvider::$registered = false;
    }

    public function testCanBindAndResolveClass(): void
    {
        $this->container->bind(DummyDependency::class);

        $this->assertTrue($this->container->has(DummyDependency::class));
        $instance = $this->container->get(DummyDependency::class);

        $this->assertInstanceOf(DummyDependency::class, $instance);
    }

    public function testCanBindInterfaceToImplementation(): void
    {
        $this->container->bind(DummyInterface::class, DummyImplementation::class);

        $instance = $this->container->get(DummyInterface::class);
        $this->assertInstanceOf(DummyImplementation::class, $instance);
    }

    public function testAutowiringResolvesNestedDependencies(): void
    {
        $service = $this->container->get(DummyService::class);

        $this->assertInstanceOf(DummyService::class, $service);
        $this->assertInstanceOf(DummyDependency::class, $service->dependency);
    }

    public function testClosureBindingResolution(): void
    {
        $this->container->bind('custom_value', fn () => 'hello_world');

        $this->assertEquals('hello_world', $this->container->get('custom_value'));
    }

    public function testNonInstantiableClassThrowsException(): void
    {
        $this->expectException(\Throwable::class);
        $this->container->get(DummyInterface::class);
    }

    public function testReflectionCacheCachesMetadataAndCanBeCleared(): void
    {
        Container::clearReflectionCache();

        $service1 = $this->container->get(DummyService::class);
        $service2 = $this->container->get(DummyService::class);

        $this->assertInstanceOf(DummyService::class, $service1);
        $this->assertInstanceOf(DummyService::class, $service2);
        $this->assertNotSame($service1, $service2);

        Container::clearReflectionCache();
        $service3 = $this->container->get(DummyService::class);
        $this->assertInstanceOf(DummyService::class, $service3);
    }

    public function testScopedResolutionPersistsUntilForgetScoped(): void
    {
        $this->container->scoped('scoped_item', static fn (): \stdClass => new \stdClass());
        $first = $this->container->get('scoped_item');
        $second = $this->container->get('scoped_item');
        $this->assertSame($first, $second);

        $this->container->forgetScoped();
        $third = $this->container->get('scoped_item');
        $this->assertNotSame($first, $third);
    }

    public function testLazyResolvesProxyAndDefersCreation(): void
    {
        $tracker = new class () {
            public bool $created = false;
        };
        $this->container->lazy('lazy_svc', static function () use ($tracker): \stdClass {
            $tracker->created = true;
            $obj = new \stdClass();
            $obj->val = 42;
            return $obj;
        });

        $proxy = $this->container->get('lazy_svc');
        $this->assertInstanceOf(\Closure::class, $proxy);
        $this->assertFalse($tracker->created);

        $real = $proxy();
        $this->assertTrue($tracker->created);
        $this->assertSame(42, $real->val);
    }

    public function testDeferredProviderIsRegisteredOnlyWhenServiceIsResolved(): void
    {
        $provider = new DummyDeferredProvider();
        $this->container->addDeferredProvider($provider);

        $this->assertFalse(DummyDeferredProvider::$registered);
        $instance = $this->container->get('deferred_service');
        $this->assertTrue(DummyDeferredProvider::$registered);
        $this->assertInstanceOf(DummyDependency::class, $instance);
    }

    public function testHasReturnsTrueForInstantiableClass(): void
    {
        $this->assertTrue($this->container->has(\stdClass::class));
        $this->assertTrue($this->container->has(DummyService::class));
        $instance = $this->container->get(\stdClass::class);
        $this->assertInstanceOf(\stdClass::class, $instance);
    }

    public function testHasReturnsFalseForUnresolvableIdentifierAndGetThrowsNotFoundException(): void
    {
        $this->assertFalse($this->container->has('NonExistentCustomServiceIdentifier'));
        $this->expectException(\Psr\Container\NotFoundExceptionInterface::class);
        $this->container->get('NonExistentCustomServiceIdentifier');
    }
}
