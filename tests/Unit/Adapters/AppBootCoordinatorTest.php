<?php

declare(strict_types=1);

namespace Tests\Unit\Adapters;

use App\Adapters\AppBootCoordinator;
use App\Core\Container;
use Framework\Engine\BootCoordinator;
use Framework\Contracts\Extension\ExtensionRuntimeSnapshot;
use Framework\Contracts\Extension\ExtensionFeatureAvailabilityInterface;
use PHPUnit\Framework\TestCase;

final class AppBootCoordinatorTest extends TestCase
{
    public function testInstantiatesCoordinatorWithCustomDirectories(): void
    {
        $coordinator = new AppBootCoordinator(null, [__DIR__]);
        self::assertInstanceOf(BootCoordinator::class, $coordinator->getCoordinator());
    }

    public function testBootReturnsExtensionSnapshot(): void
    {
        $coordinator = new AppBootCoordinator(null, []);
        $container = new Container();
        $snapshot = $coordinator->boot($container);

        self::assertInstanceOf(ExtensionRuntimeSnapshot::class, $snapshot);
        self::assertTrue($container->has(ExtensionFeatureAvailabilityInterface::class));
    }
}
