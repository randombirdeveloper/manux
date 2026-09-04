<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Plugins\ForumOverviewPlugin\DTO\OverviewSettings;
use App\Plugins\ForumOverviewPlugin\Migrations\CreateForumOverviewSettingsTable;
use App\Plugins\ForumOverviewPlugin\Ports\OverviewSettingsRepositoryInterface;
use PDO;
use Throwable;

final class DatabaseOverviewSettingsRepository implements OverviewSettingsRepositoryInterface
{
    private PDO|MemoryPdo $pdo;
    private bool $tableEnsured = false;

    public function __construct(?Connection $connection = null, PDO|MemoryPdo|null $pdo = null)
    {
        if ($pdo !== null) {
            $this->pdo = $pdo;
        } elseif ($connection !== null) {
            $this->pdo = $connection->getPdo();
        } elseif (function_exists('app') && app()->has(Connection::class)) {
            $this->pdo = app(Connection::class)->getPdo();
        } else {
            $this->pdo = (new Connection())->getPdo();
        }
    }

    public function get(string $tenantKey): OverviewSettings
    {
        $this->ensureTable();

        try {
            $stmt = $this->pdo->prepare('SELECT config_json, schema_version FROM forum_overview_settings WHERE tenant_key = :tenant_key LIMIT 1');
            $stmt->execute([':tenant_key' => $tenantKey]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!is_array($row) || empty($row['config_json'])) {
                return OverviewSettings::default();
            }

            return OverviewSettings::fromJson((string)$row['config_json']);
        } catch (Throwable) {
            return OverviewSettings::default();
        }
    }

    public function save(string $tenantKey, OverviewSettings $settings): void
    {
        $this->ensureTable();

        $now = date('Y-m-d H:i:s');
        $json = $settings->toJson();
        $schemaVersion = $settings->schemaVersion;
        $driver = $this->pdo instanceof PDO ? (string)$this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) : 'sqlite';

        if ($driver === 'sqlite') {
            $sql = 'INSERT INTO forum_overview_settings (tenant_key, config_json, schema_version, created_at, updated_at)
                    VALUES (:tenant_key, :config_json, :schema_version, :created_at, :updated_at)
                    ON CONFLICT(tenant_key) DO UPDATE SET
                        config_json = excluded.config_json,
                        schema_version = excluded.schema_version,
                        updated_at = excluded.updated_at';
        } else {
            $sql = 'INSERT INTO forum_overview_settings (tenant_key, config_json, schema_version, created_at, updated_at)
                    VALUES (:tenant_key, :config_json, :schema_version, :created_at, :updated_at)
                    ON DUPLICATE KEY UPDATE
                        config_json = VALUES(config_json),
                        schema_version = VALUES(schema_version),
                        updated_at = VALUES(updated_at)';
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':tenant_key' => $tenantKey,
            ':config_json' => $json,
            ':schema_version' => $schemaVersion,
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);
    }

    public function reset(string $tenantKey): void
    {
        $this->ensureTable();

        $stmt = $this->pdo->prepare('DELETE FROM forum_overview_settings WHERE tenant_key = :tenant_key');
        $stmt->execute([':tenant_key' => $tenantKey]);
    }

    private function ensureTable(): void
    {
        if ($this->tableEnsured) {
            return;
        }

        try {
            (new CreateForumOverviewSettingsTable())->up($this->pdo);
            $this->tableEnsured = true;
        } catch (Throwable $e) {
            $this->tableEnsured = false;
        }
    }
}
