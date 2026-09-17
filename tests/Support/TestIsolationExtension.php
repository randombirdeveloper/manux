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
        $fixturePath = (string)($_ENV['TEST_DATABASE_FIXTURE'] ?? '');
        $databaseDirectory = (string)($_ENV['TEST_DATABASE_DIRECTORY'] ?? '');

        $driver = strtolower((string)($_ENV['DB_CONNECTION'] ?? getenv('DB_CONNECTION') ?: 'mariadb'));

        if ($driver === 'sqlite') {
            if ($fixturePath === '' || $databaseDirectory === '') {
                $testToken = (string)getmypid() . '-' . bin2hex(random_bytes(6));
                $databaseDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'forumm-phpunit-' . $testToken;
                $fixturePath = $databaseDirectory . DIRECTORY_SEPARATOR . 'fixture.sqlite';
                $_ENV['TEST_DATABASE_FIXTURE'] = $fixturePath;
                $_ENV['TEST_DATABASE_DIRECTORY'] = $databaseDirectory;
            }

            $lifecycle = new TestDatabaseLifecycle(
                $fixturePath,
                $databaseDirectory
            );
        } else {
            $lifecycle = new TestDatabaseLifecycle($driver);
        }

        $facade->registerSubscribers(
            new TestPreparationSubscriber($lifecycle),
            new TestExecutionFinishedSubscriber($lifecycle)
        );
    }
}
