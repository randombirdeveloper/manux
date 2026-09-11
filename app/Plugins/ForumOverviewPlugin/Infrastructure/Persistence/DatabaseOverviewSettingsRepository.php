<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MemoryPdo;
use App\Plugins\ForumOverviewPlugin\DTO\OverviewSettings;
use App\Plugins\ForumOverviewPlugin\Migrations\CreateForumOverviewSettingsTable;
use App\Plugins\ForumOverviewPlugin\Ports\OverviewSettingsRepositoryInterface;
use PDO;
use Throwable;

final class DatabaseOverviewSettingsRepository implements OverviewSettingsRepositoryInterface
{
    private EntityStoreInterface $em;
    private PDO|MemoryPdo $pdo;
    private bool $tableEnsured = false;

    public function __construct(
        ?Connection $connection = null,
        PDO|MemoryPdo|null $pdo = null,
        ?EntityStoreInterface $em = null
    ) {
        if ($pdo !== null) {
            $this->pdo = $pdo;
            $this->em = $em ?? new EntityManager(new Connection($pdo));
        } elseif ($connection !== null) {
            $this->pdo = $connection->getPdo();
            $this->em = $em ?? new EntityManager($connection);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->em = app(EntityStoreInterface::class);
            $conn = app()->has(Connection::class) ? app(Connection::class) : new Connection();
            $this->pdo = $conn->getPdo();
        } else {
            $conn = new Connection();
            $this->pdo = $conn->getPdo();
            $this->em = $em ?? new EntityManager($conn);
        }
    }

    public function get(string $tenantKey): OverviewSettings
    {
        $this->ensureTable();

        try {
            $row = $this->em->tableFindOne('forum_overview_settings', ['tenant_key' => $tenantKey]);

            if ($row === null || empty($row['config_json'])) {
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
        $this->em->tableUpsert('forum_overview_settings', [
            'tenant_key' => $tenantKey,
            'config_json' => $settings->toJson(),
            'schema_version' => $settings->schemaVersion,
            'created_at' => $now,
            'updated_at' => $now,
        ], ['tenant_key']);
    }

    public function reset(string $tenantKey): void
    {
        $this->ensureTable();
        $this->em->tableDelete('forum_overview_settings', ['tenant_key' => $tenantKey]);
    }

    private function ensureTable(): void
    {
        if ($this->tableEnsured) {
            return;
        }

        try {
            (new CreateForumOverviewSettingsTable())->up($this->pdo);
            $this->tableEnsured = true;
        } catch (Throwable) {
            $this->tableEnsured = false;
        }
    }
}
