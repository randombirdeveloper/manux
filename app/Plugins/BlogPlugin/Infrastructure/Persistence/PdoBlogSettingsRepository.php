<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogSettingsRepositoryInterface;
use PDO;

class PdoBlogSettingsRepository implements BlogSettingsRepositoryInterface
{
    private Connection|PDO|MemoryPdo $connection;

    public function __construct(?Connection $connection = null, PDO|MemoryPdo|null $pdo = null)
    {
        if ($pdo !== null) {
            $this->connection = $pdo;
        } elseif ($connection !== null) {
            $this->connection = $connection;
        } elseif (function_exists('app') && app()->has(Connection::class)) {
            $this->connection = app(Connection::class);
        } else {
            $this->connection = new Connection();
        }
    }

    public function get(string $tenantId, string $key, mixed $default = null): mixed
    {
        $val = (new QueryBuilder($this->connection))
            ->table('blog_settings')
            ->where('tenant_id', $tenantId)
            ->where('setting_key', $key)
            ->value('setting_value');

        if ($val === null) {
            return $default;
        }

        $decoded = json_decode((string)$val, true);
        return $decoded !== null ? $decoded : (string)$val;
    }

    public function all(string $tenantId = 'default'): array
    {
        $rows = (new QueryBuilder($this->connection))
            ->table('blog_settings')
            ->select('setting_key', 'setting_value')
            ->where('tenant_id', $tenantId)
            ->get();

        $results = [];
        foreach ($rows as $row) {
            $val = (string)$row['setting_value'];
            $decoded = json_decode($val, true);
            $results[(string)$row['setting_key']] = $decoded !== null ? $decoded : $val;
        }

        return $results;
    }

    public function set(string $tenantId, string $key, mixed $value): void
    {
        $json = is_string($value) ? $value : json_encode($value);
        $now = date('Y-m-d H:i:s');

        $id = (new QueryBuilder($this->connection))
            ->table('blog_settings')
            ->where('tenant_id', $tenantId)
            ->where('setting_key', $key)
            ->value('id');

        if ($id !== null) {
            (new QueryBuilder($this->connection))
                ->table('blog_settings')
                ->where('id', (int)$id)
                ->update(['setting_value' => $json, 'updated_at' => $now]);
        } else {
            (new QueryBuilder($this->connection))
                ->table('blog_settings')
                ->insert([
                    'tenant_id' => $tenantId,
                    'setting_key' => $key,
                    'setting_value' => $json,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
        }
    }

    public function setMultiple(string $tenantId, array $settings): void
    {
        foreach ($settings as $key => $value) {
            $this->set($tenantId, (string)$key, $value);
        }
    }
}
