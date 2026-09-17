<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\SystemMetricsProviderInterface;
use App\Database\Connection;
use App\Database\DatabaseInspectionService;

class DefaultSystemMetricsProvider implements SystemMetricsProviderInterface
{
    private Connection $connection;
    private DatabaseInspectionService $inspectionService;

    public function __construct(?Connection $connection = null, ?DatabaseInspectionService $inspectionService = null)
    {
        $this->connection = $connection ?? (function_exists('app') && app()->has(Connection::class) ? app(Connection::class) : new Connection());
        $this->inspectionService = $inspectionService ?? new DatabaseInspectionService($this->connection);
    }

    public function getMetrics(): array
    {
        $memUsage = memory_get_usage(true);
        $memPeak = memory_get_peak_usage(true);
        $diskPath = \App\Core\Path::base();
        $diskFree = @disk_free_space($diskPath);
        $diskTotal = @disk_total_space($diskPath);

        $opcacheStatus = [
            'enabled' => false,
            'hit_rate' => 0.0,
            'used_memory' => 0,
        ];

        if (function_exists('opcache_get_status')) {
            $status = @opcache_get_status(false);
            if (is_array($status) && !empty($status['opcache_enabled'])) {
                $opcacheStatus['enabled'] = true;
                $opcacheStatus['hit_rate'] = round((float)($status['opcache_statistics']['opcache_hit_rate'] ?? 0), 2);
                $opcacheStatus['used_memory'] = (int)($status['memory_usage']['used_memory'] ?? 0);
            }
        }

        $tables = $this->inspectionService->getTableMetrics();
        $dbDriver = $this->connection->getDriver();
        $dbSize = $this->inspectionService->getDatabaseSizeFormatted();

        return [
            'php_version' => PHP_VERSION,
            'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'PHP CLI / Built-in',
            'database_driver' => $dbDriver,
            'database_size' => $dbSize,
            'memory_usage' => $this->formatBytes($memUsage),
            'memory_peak' => $this->formatBytes($memPeak),
            'disk_free' => $diskFree !== false ? $this->formatBytes((int)$diskFree) : 'N/A',
            'disk_total' => $diskTotal !== false ? $this->formatBytes((int)$diskTotal) : 'N/A',
            'opcache' => $opcacheStatus,
            'extensions' => get_loaded_extensions(),
            'tables' => $tables,
        ];
    }

    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        $val = (float)$bytes;
        while ($val >= 1024 && $i < count($units) - 1) {
            $val /= 1024;
            $i++;
        }
        return round($val, 2) . ' ' . $units[$i];
    }
}
