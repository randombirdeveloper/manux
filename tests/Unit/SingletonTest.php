<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Container;
use App\Core\SingletonTrait;

class SampleSingletonService
{
    use SingletonTrait;

    public string $state = 'initial';
}

class SingletonTest
{
    public function testSingletonTraitBehavior(): void
    {
        SampleSingletonService::clearInstance();

        $instance1 = SampleSingletonService::getInstance();
        $instance1->state = 'modified';

        $instance2 = SampleSingletonService::getInstance();

        if ($instance2->state !== 'modified') {
            throw new \Exception('SingletonTrait failed to return identical singleton instance');
        }

        if ($instance1 !== $instance2) {
            throw new \Exception('SingletonTrait instances are not reference-identical');
        }
    }

    public function testContainerSingletonResolution(): void
    {
        $container = new Container();
        $container->singleton(SampleSingletonService::class);

        $obj1 = $container->get(SampleSingletonService::class);
        $obj1->state = 'container_modified';

        $obj2 = $container->get(SampleSingletonService::class);

        if ($obj2->state !== 'container_modified' || $obj1 !== $obj2) {
            throw new \Exception('Container singleton resolution failed');
        }
    }
}
