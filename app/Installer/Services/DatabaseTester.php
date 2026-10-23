<?php

declare(strict_types=1);

namespace App\Installer\Services;

use PDO;
use Throwable;

final class DatabaseTester
{
    public function testConnection(array $config): array
    {
        $driver = strtolower(trim((string)($config['driver'] ?? 'mariadb')));
        $host = (string)($config['host'] ?? '127.0.0.1');
        $port = (int)($config['port'] ?? 3306);
        $database = trim((string)($config['database'] ?? ''));
        $username = trim((string)($config['username'] ?? ''));
        $password = (string)($config['password'] ?? '');

        if ($driver === 'sqlite') {
            try {
                if ($database === '') {
                    $database = \App\Core\Path::storage('database.sqlite');
                } elseif ($database !== ':memory:') {
                    $normDb = str_replace('\\', '/', $database);
                    if (
                        str_contains($normDb, '..')
                        || str_starts_with($normDb, 'public/')
                        || str_contains($normDb, '/public/')
                        || preg_match('/\.(sqlite|sqlite3|db)$/i', $normDb) !== 1
                    ) {
                        return ['success' => false, 'error' => __('errors.validation_failed')];
                    }
                    if (!str_starts_with($database, '/') && !preg_match('/^[A-Za-z]:[\\\\\/]/', $database)) {
                        $database = \App\Core\Path::base($database);
                    }
                }
                if ($database !== ':memory:') {
                    $dbDir = dirname($database);
                    if (!is_dir($dbDir)) {
                        @mkdir($dbDir, 0775, true);
                    }
                }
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

        if (
            $database === ''
            || $username === ''
            || preg_match('/^[a-zA-Z0-9._:-]+$/', $host) !== 1
            || preg_match('/^[a-zA-Z0-9_-]+$/', $database) !== 1
        ) {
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
