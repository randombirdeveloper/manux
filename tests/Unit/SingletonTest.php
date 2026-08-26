<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Container;
use App\Core\SingletonTrait;

class SampleSingletonService
{
    use SingletonTrait;

    public string $state = 'initial';
}

class SingletonTest extends TestCase
{
    public function testSingletonTraitBehavior(): void
    {
        SampleSingletonService::clearInstance();

        $instance1 = SampleSingletonService::getInstance();
        $instance1->state = 'modified';

        $instance2 = SampleSingletonService::getInstance();

        $this->assertEquals('modified', $instance2->state, 'SingletonTrait failed to return identical singleton instance');
        $this->assertSame($instance1, $instance2, 'SingletonTrait instances are not reference-identical');
    }

    public function testContainerSingletonResolution(): void
    {
        $container = new Container();
        $container->singleton(SampleSingletonService::class);

        $obj1 = $container->get(SampleSingletonService::class);
        $obj1->state = 'container_modified';

        $obj2 = $container->get(SampleSingletonService::class);

        $this->assertEquals('container_modified', $obj2->state, 'Container singleton resolution failed');
        $this->assertSame($obj1, $obj2, 'Container singletons are not identical instance');
    }
}
