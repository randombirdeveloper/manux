<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\MaintenanceManagerInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Settings\SettingsSchemaManager;
use Throwable;

class DefaultMaintenanceManager implements MaintenanceManagerInterface
{
    private Connection $connection;
    private SettingsSchemaManager $settings;
    private EntityManager $entityManager;

    public function __construct(
        ?Connection $connection = null,
        ?SettingsSchemaManager $settings = null,
        ?EntityManager $entityManager = null
    ) {
        $this->connection = $connection ?? (app()->has(Connection::class) ? app(Connection::class) : new Connection());
        $this->settings = $settings ?? (app()->has(SettingsSchemaManager::class) ? app(SettingsSchemaManager::class) : new SettingsSchemaManager());
        $this->entityManager = $entityManager ?? new EntityManager($this->connection);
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
        $cacheDir = \App\Core\Path::storage('cache');
        $viewsDir = \App\Core\Path::storage('views');

        $this->deleteDirFiles($cacheDir);
        $this->deleteDirFiles($viewsDir);

        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
    }

    public function optimizeDatabase(): void
    {
        try {
            $this->entityManager->optimizeDatabase();
        } catch (Throwable $e) {
            error_log('[DefaultMaintenanceManager] optimizeDatabase failed: ' . $e->getMessage());
        }
    }

    public function pruneData(string $type): void
    {
        try {
            if ($type === 'audit_logs') {
                $ninetyDaysAgo = date('Y-m-d H:i:s', strtotime('-90 days'));
                $this->entityManager->tableDelete('audit_logs', ['created_at' => ['<', $ninetyDaysAgo]]);
            } elseif ($type === 'failed_jobs') {
                $this->entityManager->tableDelete('failed_jobs');
            } elseif ($type === 'tokens') {
                $now = date('Y-m-d H:i:s');
                $this->entityManager->tableDelete('personal_access_tokens', ['expires_at' => ['<', $now]]);
            }
        } catch (Throwable $e) {
            error_log('[DefaultMaintenanceManager] pruneData failed: ' . $e->getMessage());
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
                try {
                    unlink($file);
                } catch (Throwable $e) {
                    error_log((string)__('errors.internal_error') . ': ' . $file . ' - ' . $e->getMessage());
                }
            }
        }
    }
}
