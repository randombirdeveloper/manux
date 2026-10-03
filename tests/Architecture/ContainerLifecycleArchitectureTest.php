<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Core\Container;
use Exception;
use PHPUnit\Framework\TestCase;
use stdClass;

final class ContainerLifecycleArchitectureTest extends TestCase
{
    public function testCircularDependencyThrowsException(): void
    {
        $container = new Container();

        $container->bind('serviceA', function (Container $c) {
            return $c->get('serviceB');
        });

        $container->bind('serviceB', function (Container $c) {
            return $c->get('serviceA');
        });

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Circular dependency detected');

        $container->get('serviceA');
    }

    public function testScopedInstancesAreClearedOnForgetScoped(): void
    {
        $container = new Container();

        $container->scoped('scopedService', function () {
            $obj = new stdClass();
            $obj->created = microtime(true);
            return $obj;
        });

        $container->singleton('singletonService', function () {
            $obj = new stdClass();
            $obj->created = microtime(true);
            return $obj;
        });

        $scoped1 = $container->get('scopedService');
        $scoped2 = $container->get('scopedService');
        $this->assertSame($scoped1, $scoped2);

        $singleton1 = $container->get('singletonService');
        $singleton2 = $container->get('singletonService');
        $this->assertSame($singleton1, $singleton2);

        $container->forgetScoped();

        $scoped3 = $container->get('scopedService');
        $this->assertNotSame($scoped1, $scoped3);

        $singleton3 = $container->get('singletonService');
        $this->assertSame($singleton1, $singleton3);
    }
}
