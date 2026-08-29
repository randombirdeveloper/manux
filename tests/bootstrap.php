<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

if (!defined('PHPUNIT_RUNNING')) {
    define('PHPUNIT_RUNNING', true);
}

$testToken = $_ENV['TEST_TOKEN'] ?? (string)getmypid() . '-' . bin2hex(random_bytes(6));
$testDatabaseDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'forumm-phpunit-' . $testToken;
$testDatabasePath = $testDatabaseDirectory . DIRECTORY_SEPARATOR . 'fixture.sqlite';

if (!is_dir($testDatabaseDirectory)) {
    mkdir($testDatabaseDirectory, 0775, true);
}

$_ENV['APP_ENV'] = 'testing';
$_ENV['APP_DEBUG'] = 'true';
$_ENV['DB_CONNECTION'] = 'sqlite';
$_ENV['DB_DATABASE'] = $testDatabasePath;
$_ENV['DB_FALLBACK_SQLITE'] = 'false';
$_ENV['QUEUE_DRIVER'] = 'sync';
$_ENV['ADMIN_INITIAL_PASSWORD'] = 'test-admin-password-42';
$_ENV['JWT_SECRET'] = 'test-jwt-secret-value-with-32-bytes';
$_ENV['OAUTH_ENABLED'] = 'true';
$_ENV['TEST_DATABASE_FIXTURE'] = $testDatabasePath;
$_ENV['TEST_DATABASE_DIRECTORY'] = $testDatabaseDirectory;

putenv('APP_ENV=testing');
putenv('APP_DEBUG=true');
putenv('DB_CONNECTION=sqlite');
putenv('DB_DATABASE=' . $testDatabasePath);
putenv('DB_FALLBACK_SQLITE=false');
putenv('QUEUE_DRIVER=sync');
putenv('ADMIN_INITIAL_PASSWORD=test-admin-password-42');
putenv('JWT_SECRET=test-jwt-secret-value-with-32-bytes');
putenv('OAUTH_ENABLED=true');
putenv('TEST_DATABASE_FIXTURE=' . $testDatabasePath);
putenv('TEST_DATABASE_DIRECTORY=' . $testDatabaseDirectory);

$container = \App\Core\Container::getInstance();
$providers = require __DIR__ . '/../config/providers.php';
foreach ($providers as $providerClass) {
    $provider = new $providerClass($container);
    $provider->register();
    $provider->boot();
}

$testConnection = new \App\Database\Connection([
    'driver' => 'sqlite',
    'database' => $testDatabasePath,
]);
$testMigrationRunner = new \App\Database\MigrationRunner($testConnection);
$testMigrationRunner->runUp();
$testEntityManager = new \App\Database\EntityManager($testConnection);
$testDatabaseSeeder = new \Database\Seeders\DatabaseSeeder();
$testDatabaseSeeder->run($testEntityManager);

unset($testDatabaseSeeder, $testEntityManager, $testMigrationRunner, $testConnection, $providers, $providerClass, $provider, $container);
