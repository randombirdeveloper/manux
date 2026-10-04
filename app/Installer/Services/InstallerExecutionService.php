<?php

declare(strict_types=1);

namespace App\Installer\Services;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use Database\Seeders\ProductionBootstrapSeeder;

final class InstallerExecutionService
{
    public function __construct(
        private readonly EnvironmentWriter $environmentWriter,
        private readonly string $baseDir
    ) {
    }

    public function execute(array $dbConfig, array $siteConfig, string $locale): void
    {
        $envParams = [
            'app_name' => $siteConfig['site_name'] ?? 'Manux Forum',
            'app_url' => $siteConfig['site_url'] ?? 'http://127.0.0.1:8000',
            'locale' => $locale,
            'db_connection' => $dbConfig['driver'] ?? 'mariadb',
            'db_host' => $dbConfig['host'] ?? '127.0.0.1',
            'db_port' => (int)($dbConfig['port'] ?? 3306),
            'db_name' => $dbConfig['database'] ?? '',
            'db_user' => $dbConfig['username'] ?? '',
            'db_pass' => $dbConfig['password'] ?? '',
        ];

        $envWritten = $this->environmentWriter->generate($envParams, $this->baseDir . '/.env');
        if (!$envWritten) {
            throw new \RuntimeException(__('errors.storage_write_failed'));
        }

        $conn = new Connection([
            'driver' => $dbConfig['driver'] ?? 'mariadb',
            'host' => $dbConfig['host'] ?? '127.0.0.1',
            'port' => (int)($dbConfig['port'] ?? 3306),
            'database' => $dbConfig['database'] ?? '',
            'username' => $dbConfig['username'] ?? '',
            'password' => $dbConfig['password'] ?? '',
        ]);

        $migrationRunner = new MigrationRunner($conn);
        $migrationRunner->runUp();

        $em = new EntityManager($conn);
        $seeder = new ProductionBootstrapSeeder(
            (string)$siteConfig['admin_username'],
            (string)$siteConfig['admin_email'],
            (string)$siteConfig['admin_password'],
            (string)$siteConfig['site_name'],
            (string)$siteConfig['site_url']
        );
        $seeder->run($em);

        $installedPayload = [
            'installed_at' => date('Y-m-d H:i:s'),
            'version' => '2.2.0',
            'environment' => 'production',
        ];
        file_put_contents($this->baseDir . '/storage/framework/installed.json', (string)json_encode($installedPayload, JSON_PRETTY_PRINT));
    }
}
