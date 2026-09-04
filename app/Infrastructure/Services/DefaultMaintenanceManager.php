<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\MaintenanceManagerInterface;
use App\Database\Connection;
use App\Settings\SettingsSchemaManager;
use PDO;
use Throwable;

class DefaultMaintenanceManager implements MaintenanceManagerInterface
{
    private Connection $connection;
    private SettingsSchemaManager $settings;

    public function __construct(
        ?Connection $connection = null,
        ?SettingsSchemaManager $settings = null
    ) {
        $this->connection = $connection ?? (app()->has(Connection::class) ? app(Connection::class) : new Connection());
        $this->settings = $settings ?? (app()->has(SettingsSchemaManager::class) ? app(SettingsSchemaManager::class) : new SettingsSchemaManager());
    }

    public function isMaintenanceActive(): bool
    {
        return (bool)filter_var($this->settings->getSetting('maintenance_mode', false), FILTER_VALIDATE_BOOLEAN);
    }

    public function getMaintenanceMessage(): string
    {
        return (string)$this->settings->getSetting('maintenance_message', '');
    }

    public function getAllowedIps(): string
    {
        return (string)$this->settings->getSetting('maintenance_allowed_ips', '');
    }

    public function updateMaintenance(bool $active, string $message = '', string $allowedIps = ''): void
    {
        $this->settings->updateSetting('maintenance_mode', $active ? '1' : '0');
        $this->settings->updateSetting('maintenance_message', $message);
        $this->settings->updateSetting('maintenance_allowed_ips', $allowedIps);
    }

    public function clearCache(): void
    {
        $cacheDir = defined('ROOT_DIR') ? ROOT_DIR . '/storage/cache' : dirname(__DIR__, 3) . '/storage/cache';
        $viewsDir = defined('ROOT_DIR') ? ROOT_DIR . '/storage/views' : dirname(__DIR__, 3) . '/storage/views';

        $this->deleteDirFiles($cacheDir);
        $this->deleteDirFiles($viewsDir);

        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
    }

    public function optimizeDatabase(): void
    {
        try {
            $pdo = $this->connection->getPdo();
            $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

            if ($driver === 'sqlite') {
                $pdo->exec('VACUUM');
                $pdo->exec('ANALYZE');
            }
        } catch (Throwable $e) {
            $optimized = false;
        }
    }

    public function pruneData(string $type): void
    {
        try {
            $pdo = $this->connection->getPdo();
            if ($type === 'audit_logs') {
                $ninetyDaysAgo = date('Y-m-d H:i:s', strtotime('-90 days'));
                $stmt = $pdo->prepare('DELETE FROM audit_logs WHERE created_at < :date');
                if ($stmt !== false) {
                    $stmt->execute(['date' => $ninetyDaysAgo]);
                }
            } elseif ($type === 'failed_jobs') {
                $pdo->exec('DELETE FROM failed_jobs');
            } elseif ($type === 'tokens') {
                $now = date('Y-m-d H:i:s');
                $stmt = $pdo->prepare('DELETE FROM personal_access_tokens WHERE expires_at IS NOT NULL AND expires_at < :now');
                if ($stmt !== false) {
                    $stmt->execute(['now' => $now]);
                }
            }
        } catch (Throwable $e) {
            $pruned = false;
        }
    }

    private function deleteDirFiles(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $files = glob($dir . '/*');
        if ($files === false) {
            return;
        }

        foreach ($files as $file) {
            if (is_file($file) && !str_ends_with($file, '.gitkeep')) {
                @unlink($file);
            }
        }
    }
}
