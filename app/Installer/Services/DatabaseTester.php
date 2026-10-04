<?php

declare(strict_types=1);

namespace App\Installer\Services;

use PDO;
use Throwable;

final class DatabaseTester
{
    public function testConnection(array $config): array
    {
        $driver = (string)($config['driver'] ?? 'mariadb');
        $host = (string)($config['host'] ?? '127.0.0.1');
        $port = (int)($config['port'] ?? 3306);
        $database = (string)($config['database'] ?? '');
        $username = (string)($config['username'] ?? '');
        $password = (string)($config['password'] ?? '');

        if ($driver === 'sqlite') {
            try {
                $pdo = new PDO('sqlite:' . $database, null, null, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                ]);
                $pdo->exec('CREATE TABLE IF NOT EXISTS __installer_test (id INTEGER PRIMARY KEY)');
                $pdo->exec('DROP TABLE __installer_test');
                return ['success' => true, 'version' => 'SQLite ' . $pdo->getAttribute(PDO::ATTR_SERVER_VERSION)];
            } catch (Throwable $e) {
                return ['success' => false, 'error' => $e->getMessage()];
            }
        }

        if ($database === '' || $username === '') {
            return ['success' => false, 'error' => __('errors.validation_failed')];
        }

        try {
            $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";
            $pdo = new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 5,
            ]);

            $version = (string)$pdo->getAttribute(PDO::ATTR_SERVER_VERSION);

            $testTable = '__installer_perm_check_' . bin2hex(random_bytes(4));
            $pdo->exec("CREATE TABLE `{$testTable}` (`id` INT AUTO_INCREMENT PRIMARY KEY, `val` VARCHAR(32)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $pdo->exec("INSERT INTO `{$testTable}` (`val`) VALUES ('ok')");
            $stmt = $pdo->query("SELECT `val` FROM `{$testTable}` WHERE `id` = 1");
            $row = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : null;
            $pdo->exec("DROP TABLE `{$testTable}`");

            if (!$row || ($row['val'] ?? '') !== 'ok') {
                return ['success' => false, 'error' => __('errors.database_locked')];
            }

            return [
                'success' => true,
                'version' => $version,
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
}
