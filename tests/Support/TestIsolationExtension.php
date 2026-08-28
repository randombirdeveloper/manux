<?php

declare(strict_types=1);

namespace Tests\Support;

use PHPUnit\Runner\Extension\Extension;
use PHPUnit\Runner\Extension\Facade;
use PHPUnit\Runner\Extension\ParameterCollection;
use PHPUnit\TextUI\Configuration\Configuration;

final class TestIsolationExtension implements Extension
{
    public function bootstrap(Configuration $configuration, Facade $facade, ParameterCollection $parameters): void
    {
        $lifecycle = new TestDatabaseLifecycle(
            (string)$_ENV['TEST_DATABASE_FIXTURE'],
            (string)$_ENV['TEST_DATABASE_DIRECTORY']
        );

        $facade->registerSubscribers(
            new TestPreparationSubscriber($lifecycle)
        );
    }
}
