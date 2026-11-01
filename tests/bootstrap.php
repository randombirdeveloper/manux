<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

$testAutoloader = \Framework\Engine\ExtensionAutoloader::getInstance(
    __DIR__ . '/../storage/framework/cache/extensions-autoload.php'
);
$officialDirs = glob(__DIR__ . '/../extensions/official/*', GLOB_ONLYDIR) ?: [];
foreach ($officialDirs as $officialDir) {
    $manifestPath = $officialDir . '/extension.json';
    if (file_exists($manifestPath)) {
        $json = json_decode((string)file_get_contents($manifestPath), true);
        if (is_array($json) && isset($json['autoload']['psr-4']) && is_array($json['autoload']['psr-4'])) {
            foreach ($json['autoload']['psr-4'] as $prefix => $path) {
                $testAutoloader->addPsr4((string)$prefix, (string)$path, $officialDir);
            }
        }
    }
}

if (!defined('PHPUNIT_RUNNING')) {
    define('PHPUNIT_RUNNING', true);
}

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new \ErrorException($message, 0, $severity, $file, $line);
});

$testToken = $_ENV['TEST_TOKEN'] ?? (string)getmypid() . '-' . bin2hex(random_bytes(4));
$connectionName = strtolower((string)($_ENV['DB_CONNECTION'] ?? getenv('DB_CONNECTION') ?: 'mariadb'));
$testCacheDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'manux-phpunit-cache-' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $testToken);

$_ENV['APP_ENV'] = 'testing';
$_ENV['APP_DEBUG'] = 'true';
$_ENV['APP_URL'] = 'http://localhost:8080';
$_ENV['QUEUE_DRIVER'] = 'sync';
$_ENV['ADMIN_INITIAL_PASSWORD'] = 'test-admin-password-42';
$_ENV['JWT_SECRET'] = 'test-jwt-secret-value-with-32-bytes';
$_ENV['OAUTH_ENABLED'] = 'true';
$_ENV['TEST_TOKEN'] = $testToken;
$_ENV['TEST_CACHE_DIRECTORY'] = $testCacheDirectory;
$_ENV['CACHE_PATH'] = $testCacheDirectory;

putenv('APP_ENV=testing');
putenv('APP_DEBUG=true');
putenv('APP_URL=http://localhost:8080');
putenv('QUEUE_DRIVER=sync');
putenv('ADMIN_INITIAL_PASSWORD=test-admin-password-42');
putenv('JWT_SECRET=test-jwt-secret-value-with-32-bytes');
putenv('OAUTH_ENABLED=true');
putenv('TEST_TOKEN=' . $testToken);
putenv('TEST_CACHE_DIRECTORY=' . $testCacheDirectory);
putenv('CACHE_PATH=' . $testCacheDirectory);

$testSessionDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'manux-phpunit-session-' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $testToken);
if (!is_dir($testSessionDirectory)) {
    mkdir($testSessionDirectory, 0775, true);
}
if (session_status() === PHP_SESSION_NONE) {
    @session_save_path($testSessionDirectory);
}

if ($connectionName === 'sqlite') {
    $testDatabaseDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'manux-phpunit-' . $testToken;
    $testDatabasePath = $testDatabaseDirectory . DIRECTORY_SEPARATOR . 'fixture.sqlite';

    if (!is_dir($testDatabaseDirectory)) {
        mkdir($testDatabaseDirectory, 0775, true);
    }

    $_ENV['DB_CONNECTION'] = 'sqlite';
    $_ENV['DB_DRIVER'] = 'sqlite';
    $_ENV['DB_DATABASE'] = $testDatabasePath;
    $_ENV['DB_SQLITE_DATABASE'] = $testDatabasePath;
    $_ENV['TEST_DATABASE_FIXTURE'] = $testDatabasePath;
    $_ENV['TEST_DATABASE_DIRECTORY'] = $testDatabaseDirectory;

    putenv('DB_CONNECTION=sqlite');
    putenv('DB_DRIVER=sqlite');
    putenv('DB_DATABASE=' . $testDatabasePath);
    putenv('DB_SQLITE_DATABASE=' . $testDatabasePath);
    putenv('TEST_DATABASE_FIXTURE=' . $testDatabasePath);
    putenv('TEST_DATABASE_DIRECTORY=' . $testDatabaseDirectory);

    \App\Core\Config::load(__DIR__ . '/../config');

    $testConnection = new \App\Database\Connection([
        'driver' => 'sqlite',
        'database' => $testDatabasePath,
    ]);
    register_shutdown_function(static function () use ($testDatabaseDirectory, $testCacheDirectory, $testSessionDirectory): void {
        try {
            if (is_dir($testDatabaseDirectory)) {
                $files = glob($testDatabaseDirectory . '/*') ?: [];
                foreach ($files as $file) {
                    @unlink($file);
                }
                @rmdir($testDatabaseDirectory);
            }
            if (is_dir($testCacheDirectory)) {
                $files = glob($testCacheDirectory . '/*') ?: [];
                foreach ($files as $file) {
                    @unlink($file);
                }
                @rmdir($testCacheDirectory);
            }
            if (is_dir($testSessionDirectory)) {
                $files = glob($testSessionDirectory . '/*') ?: [];
                foreach ($files as $file) {
                    @unlink($file);
                }
                @rmdir($testSessionDirectory);
            }
        } catch (\Throwable) {
        }
    });
} else {
    $dbHost = $_ENV['DB_HOST'] ?? getenv('DB_HOST') ?: '127.0.0.1';
    $dbPort = (int)($_ENV['DB_PORT'] ?? getenv('DB_PORT') ?: 3306);
    $dbUser = $_ENV['DB_USERNAME'] ?? getenv('DB_USERNAME') ?: 'forum_user';
    $dbPass = $_ENV['DB_PASSWORD'] ?? getenv('DB_PASSWORD') ?: 'forum_secret';
    $testDbName = 'manux_test_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $testToken);

    $_ENV['DB_CONNECTION'] = $connectionName;
    $_ENV['DB_DRIVER'] = $connectionName;
    $_ENV['DB_HOST'] = $dbHost;
    $_ENV['DB_PORT'] = (string)$dbPort;
    $_ENV['DB_DATABASE'] = $testDbName;
    $_ENV['DB_USERNAME'] = $dbUser;
    $_ENV['DB_PASSWORD'] = $dbPass;
    $_ENV['TEST_WORKER_DB'] = $testDbName;

    putenv('DB_CONNECTION=' . $connectionName);
    putenv('DB_DRIVER=' . $connectionName);
    putenv('DB_HOST=' . $dbHost);
    putenv('DB_PORT=' . $dbPort);
    putenv('DB_DATABASE=' . $testDbName);
    putenv('DB_USERNAME=' . $dbUser);
    putenv('DB_PASSWORD=' . $dbPass);
    putenv('TEST_WORKER_DB=' . $testDbName);

    $serverPdo = new PDO("mysql:host={$dbHost};port={$dbPort};charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $serverPdo->exec("CREATE DATABASE IF NOT EXISTS `{$testDbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    unset($serverPdo);

    register_shutdown_function(static function () use ($testCacheDirectory, $testSessionDirectory): void {
        try {
            if (is_dir($testCacheDirectory)) {
                $files = glob($testCacheDirectory . '/*') ?: [];
                foreach ($files as $file) {
                    @unlink($file);
                }
                @rmdir($testCacheDirectory);
            }
            if (is_dir($testSessionDirectory)) {
                $files = glob($testSessionDirectory . '/*') ?: [];
                foreach ($files as $file) {
                    @unlink($file);
                }
                @rmdir($testSessionDirectory);
            }
        } catch (\Throwable) {
        }
    });

    \App\Core\Config::load(__DIR__ . '/../config');

    $testConnection = new \App\Database\Connection([
        'driver' => $connectionName,
        'host' => $dbHost,
        'port' => $dbPort,
        'database' => $testDbName,
        'username' => $dbUser,
        'password' => $dbPass,
    ]);
}

$container = \App\Core\Container::getInstance();
$providers = \App\Core\FileLoader::load('config.providers');
foreach ($providers as $providerClass) {
    $provider = new $providerClass($container);
    $provider->register();
    $provider->boot();
}

$testMigrationRunner = new \App\Database\MigrationRunner($testConnection);
$testMigrationRunner->runUp();

$extSource = new \Framework\Adapter\Source\LocalDirectoryExtensionSource([
    \App\Core\Path::app('Modules'),
    \App\Core\Path::app('Plugins'),
]);
$extMigrations = [];
foreach ($extSource->discover() as $manifest) {
    $providerClass = $manifest->getProviderClass();
    if (class_exists($providerClass)) {
        $provider = new $providerClass();
        if ($provider instanceof \Framework\Contracts\Extension\MigrationContributorInterface) {
            $extMigrations[$manifest->getId()] = $provider->migrations();
        }
    }
}
$testPdo = $testConnection->getPdo();
if ($testPdo instanceof \PDO) {
    (new \Framework\Adapter\Database\MigrationCoordinator())->migrate($testPdo, $extMigrations);
}

$testEntityManager = new \App\Database\EntityManager($testConnection);
$testDatabaseSeeder = new \Database\Seeders\DatabaseSeeder();
$testDatabaseSeeder->run($testEntityManager);

unset($testDatabaseSeeder, $testEntityManager, $testMigrationRunner, $testConnection, $providers, $providerClass, $provider, $container, $extSource, $extMigrations, $testPdo);
