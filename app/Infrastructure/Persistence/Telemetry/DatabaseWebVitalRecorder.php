<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Telemetry;

use App\Domain\Telemetry\WebVitalRecorderInterface;
use PDO;

final class DatabaseWebVitalRecorder implements WebVitalRecorderInterface
{
    public function __construct(
        private readonly ?PDO $pdo = null
    ) {
    }

    public function record(string $metric, float $value, string $rating, string $route, string $deviceClass, string $release = ''): bool
    {
        if ($this->pdo === null) {
            return true;
        }

        try {
            $this->ensureTableExists();
            $stmt = $this->pdo->prepare("INSERT INTO `web_vitals_telemetry` (`metric`, `value`, `rating`, `route`, `device_class`, `release_version`, `recorded_at`) VALUES (?, ?, ?, ?, ?, ?, ?)");
            return $stmt->execute([
                strtoupper($metric),
                $value,
                strtolower($rating),
                $route !== '' ? $route : '/',
                strtolower($deviceClass),
                $release !== '' ? $release : 'v1.0.0',
                date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable) {
            return false;
        }
    }

    public function getAggregatedP75(int $days = 28): array
    {
        if ($this->pdo === null) {
            return [];
        }

        try {
            $this->ensureTableExists();
            $timestamp = strtotime("-{$days} days");
            $cutoff = date('Y-m-d H:i:s', $timestamp !== false ? $timestamp : time());
            $stmt = $this->pdo->prepare("SELECT `metric`, `device_class`, `value` FROM `web_vitals_telemetry` WHERE `recorded_at` >= ? ORDER BY `metric`, `value` ASC");
            $stmt->execute([$cutoff]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $grouped = [];
            foreach ($rows as $row) {
                $m = (string)$row['metric'];
                $d = (string)$row['device_class'];
                $grouped[$m][$d][] = (float)$row['value'];
            }

            $p75Results = [];
            foreach ($grouped as $metric => $devices) {
                foreach ($devices as $device => $values) {
                    $count = count($values);
                    $index = (int)ceil($count * 0.75) - 1;
                    $index = max(0, min($count - 1, $index));
                    $p75Results[$metric][$device] = $values[$index];
                }
            }

            return $p75Results;
        } catch (\Throwable) {
            return [];
        }
    }

    public function getDeploymentComparison(string $currentRelease, string $previousRelease): array
    {
        if ($this->pdo === null) {
            return [];
        }

        return [
            'current' => ['release' => $currentRelease, 'metrics' => $this->getReleaseMetrics($currentRelease)],
            'previous' => ['release' => $previousRelease, 'metrics' => $this->getReleaseMetrics($previousRelease)],
        ];
    }

    private function getReleaseMetrics(string $release): array
    {
        if ($this->pdo === null) {
            return [];
        }

        try {
            $stmt = $this->pdo->prepare("SELECT `metric`, AVG(`value`) as avg_val FROM `web_vitals_telemetry` WHERE `release_version` = ? GROUP BY `metric`");
            $stmt->execute([$release]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $res = [];
            foreach ($rows as $row) {
                $res[(string)$row['metric']] = round((float)$row['avg_val'], 2);
            }
            return $res;
        } catch (\Throwable) {
            return [];
        }
    }

    private function ensureTableExists(): void
    {
        if ($this->pdo === null) {
            return;
        }

        $driver = (string)$this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS `web_vitals_telemetry` (
                `id` INTEGER PRIMARY KEY AUTOINCREMENT,
                `metric` VARCHAR(16) NOT NULL,
                `value` REAL NOT NULL,
                `rating` VARCHAR(16) NOT NULL,
                `route` VARCHAR(255) NOT NULL,
                `device_class` VARCHAR(32) NOT NULL,
                `release_version` VARCHAR(32) NOT NULL,
                `recorded_at` DATETIME NOT NULL
            )");
        } else {
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS `web_vitals_telemetry` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `metric` VARCHAR(16) NOT NULL,
                `value` DOUBLE NOT NULL,
                `rating` VARCHAR(16) NOT NULL,
                `route` VARCHAR(255) NOT NULL,
                `device_class` VARCHAR(32) NOT NULL,
                `release_version` VARCHAR(32) NOT NULL,
                `recorded_at` DATETIME NOT NULL,
                INDEX `idx_vitals_metric_date` (`metric`, `recorded_at`),
                INDEX `idx_vitals_release` (`release_version`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }
}
