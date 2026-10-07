<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../app/helpers.php';

use App\Core\Config;
use App\Core\Path;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use Database\Seeders\DatabaseSeeder;
use Framework\Adapter\Database\MigrationCoordinator;
use Framework\Adapter\Source\LocalDirectoryExtensionSource;
use Framework\Contracts\Extension\MigrationContributorInterface;

$baseDir = dirname(__DIR__);
$fixtureDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'forumm-test-fixtures';
if (!is_dir($fixtureDir)) {
    mkdir($fixtureDir, 0775, true);
}

$sqlitePath = $fixtureDir . DIRECTORY_SEPARATOR . 'base_test.sqlite';
if (file_exists($sqlitePath)) {
    unlink($sqlitePath);
}

$_ENV['APP_ENV'] = 'testing';
$_ENV['DB_CONNECTION'] = 'sqlite';
$_ENV['DB_DATABASE'] = $sqlitePath;
$_ENV['DB_SQLITE_DATABASE'] = $sqlitePath;

Config::load(Path::config());

$conn = new Connection([
    'driver' => 'sqlite',
    'database' => $sqlitePath,
]);

$migrationRunner = new MigrationRunner($conn);
$migrationRunner->runUp();

$extSource = new LocalDirectoryExtensionSource([
    Path::app('Modules'),
    Path::app('Plugins'),
    Path::base('plugins'),
]);

$extMigrations = [];
foreach ($extSource->discover() as $manifest) {
    $providerClass = $manifest->getProviderClass();
    if (class_exists($providerClass)) {
        $provider = new $providerClass();
        if ($provider instanceof MigrationContributorInterface) {
            $extMigrations[$manifest->getId()] = $provider->migrations();
        }
    }
}

$pdo = $conn->getPdo();
if ($pdo instanceof PDO) {
    (new MigrationCoordinator())->migrate($pdo, $extMigrations);
}

$em = new EntityManager($conn);
$seeder = new DatabaseSeeder();
$seeder->run($em);

echo "Test database fixture prepared successfully at: {$sqlitePath}" . PHP_EOL;
exit(0);
