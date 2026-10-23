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
    private static ?\WeakMap $settingsCache = null;

    public function __construct(
        ?Connection $connection = null,
        PDO|MemoryPdo|null $pdo = null,
        ?EntityStoreInterface $em = null
    ) {
        $c = function_exists('app') ? app() : null;
        if ($pdo !== null) {
            $this->pdo = $pdo;
            $this->em = $em ?? new EntityManager(new Connection($pdo));
        } elseif ($connection !== null) {
            $this->pdo = $connection->getPdo();
            $this->em = $em ?? new EntityManager($connection);
        } elseif ($c !== null && $c->has(EntityStoreInterface::class)) {
            $this->em = $c->get(EntityStoreInterface::class);
            $conn = $c->has(Connection::class) ? $c->get(Connection::class) : new Connection();
            $this->pdo = $conn->getPdo();
        } else {
            $conn = new Connection();
            $this->pdo = $conn->getPdo();
            $this->em = $em ?? new EntityManager($conn);
        }
    }

    public function get(string $tenantKey): OverviewSettings
    {
        $cache = self::$settingsCache ??= new \WeakMap();
        $pdoCache = $cache[$this->pdo] ?? [];
        if (isset($pdoCache[$tenantKey])) {
            return $pdoCache[$tenantKey];
        }

        $driver = '';
        try {
            $driver = (string)$this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        } catch (Throwable) {
            $driver = '';
        }

        if ($driver === 'sqlite') {
            $this->ensureTable();
        }

        try {
            $row = $this->em->tableFindOne('forum_overview_settings', ['tenant_key' => $tenantKey]);
            $this->tableEnsured = true;
        } catch (Throwable) {
            $this->ensureTable();
            try {
                $row = $this->em->tableFindOne('forum_overview_settings', ['tenant_key' => $tenantKey]);
            } catch (Throwable) {
                $row = null;
            }
        }

        if ($row === null || empty($row['config_json'])) {
            $settings = OverviewSettings::default();
        } else {
            try {
                $settings = OverviewSettings::fromJson((string)$row['config_json']);
            } catch (Throwable) {
                $settings = OverviewSettings::default();
            }
        }

        $pdoCache[$tenantKey] = $settings;
        $cache[$this->pdo] = $pdoCache;

        return $settings;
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

        self::$settingsCache = new \WeakMap();
    }

    public function reset(string $tenantKey): void
    {
        $this->ensureTable();
        $this->em->tableDelete('forum_overview_settings', ['tenant_key' => $tenantKey]);
        self::$settingsCache = new \WeakMap();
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
