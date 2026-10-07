<?php

declare(strict_types=1);

namespace Tests\Contract;

use Framework\Container\Container;
use Framework\Container\Exception\ContainerException;
use Framework\Container\Exception\EntryNotFoundException;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use stdClass;

final class ContainerContractTest extends TestCase
{
    public function testGetThrowsNotFoundExceptionForUnknownService(): void
    {
        $container = new Container();

        $this->expectException(NotFoundExceptionInterface::class);
        $this->expectException(EntryNotFoundException::class);

        $container->get('NonExistentServiceIdentifier');
    }

    public function testHasReturnsTrueForBoundAndFalseForUnknown(): void
    {
        $container = new Container();
        self::assertFalse($container->has('NonExistentServiceIdentifier'));

        $container->bind('sample.service', fn () => new stdClass());
        self::assertTrue($container->has('sample.service'));
    }

    public function testSingletonReturnsSameInstance(): void
    {
        $container = new Container();
        $container->singleton('sample.singleton', fn () => new stdClass());

        $first = $container->get('sample.singleton');
        $second = $container->get('sample.singleton');

        self::assertSame($first, $second);
    }

    public function testScopedReturnsNewInstanceAfterForgetScoped(): void
    {
        $container = new Container();
        $container->scoped('sample.scoped', fn () => new stdClass());

        $first = $container->get('sample.scoped');
        $second = $container->get('sample.scoped');
        self::assertSame($first, $second);

        $container->forgetScoped();

        $third = $container->get('sample.scoped');
        self::assertNotSame($first, $third);
    }

    public function testInstanceBindsSpecificObject(): void
    {
        $container = new Container();
        $instance = new stdClass();
        $container->instance('my.instance', $instance);

        self::assertSame($instance, $container->get('my.instance'));
    }

    public function testCircularDependencyThrowsContainerException(): void
    {
        $container = new Container();
        $container->bind('service.a', fn (Container $c) => $c->get('service.b'));
        $container->bind('service.b', fn (Container $c) => $c->get('service.a'));

        $this->expectException(ContainerExceptionInterface::class);
        $this->expectException(ContainerException::class);

        $container->get('service.a');
    }
}
