<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogSettingsRepositoryInterface;
use PDO;

class PdoBlogSettingsRepository implements BlogSettingsRepositoryInterface
{
    private PDO|MemoryPdo $pdo;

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

    public function get(string $tenantId, string $key, mixed $default = null): mixed
    {
        $stmt = $this->pdo->prepare('SELECT setting_value FROM blog_settings WHERE tenant_id = :tenant_id AND setting_key = :key LIMIT 1');
        $stmt->execute(['tenant_id' => $tenantId, 'key' => $key]);
        $val = $stmt->fetchColumn();

        if ($val === false) {
            return $default;
        }

        $decoded = json_decode((string)$val, true);
        return $decoded !== null ? $decoded : (string)$val;
    }

    public function all(string $tenantId = 'default'): array
    {
        $stmt = $this->pdo->prepare('SELECT setting_key, setting_value FROM blog_settings WHERE tenant_id = :tenant_id');
        $stmt->execute(['tenant_id' => $tenantId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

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

        $stmt = $this->pdo->prepare('SELECT id FROM blog_settings WHERE tenant_id = :tenant_id AND setting_key = :key LIMIT 1');
        $stmt->execute(['tenant_id' => $tenantId, 'key' => $key]);
        $id = $stmt->fetchColumn();

        if ($id !== false) {
            $upd = $this->pdo->prepare('UPDATE blog_settings SET setting_value = :val, updated_at = :updated_at WHERE id = :id');
            $upd->execute(['val' => $json, 'updated_at' => $now, 'id' => $id]);
        } else {
            $ins = $this->pdo->prepare('INSERT INTO blog_settings (tenant_id, setting_key, setting_value, created_at, updated_at) VALUES (:tenant_id, :key, :val, :created_at, :updated_at)');
            $ins->execute([
                'tenant_id' => $tenantId,
                'key' => $key,
                'val' => $json,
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
