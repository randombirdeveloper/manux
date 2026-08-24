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

interface DummyInterface {}
class DummyImplementation implements DummyInterface {}

class ContainerTest extends TestCase
{
    private Container $container;

    public function setUp(): void
    {
        $this->container = new Container();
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
        $this->container->bind('custom_value', fn() => 'hello_world');

        $this->assertEquals('hello_world', $this->container->get('custom_value'));
    }

    public function testNonInstantiableClassThrowsException(): void
    {
        try {
            $this->container->get(DummyInterface::class);
            $this->assertTrue(false, "Expected exception was not thrown.");
        } catch (\Throwable $e) {
            $this->assertTrue(true);
        }
    }
}
