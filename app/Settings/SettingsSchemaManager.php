<?php

declare(strict_types=1);

namespace App\Settings;

use App\Core\Config;
use App\Database\Connection;
use PDO;
use Throwable;

class SettingsSchemaManager
{
    private static array $schema = [
        'site_name' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.site_name',
            'default' => 'Enterprise Forum',
        ],
        'site_url' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.site_url',
            'default' => 'http://localhost:8080',
        ],
        'site_description' => [
            'type' => 'textarea',
            'label' => 'admin.modules.settings.site_description',
            'default' => 'Enterprise Dockerized PHP Forum Framework with Clean Architecture.',
        ],
        'site_keywords' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.site_keywords',
            'default' => 'forum, php, enterprise, clean-architecture, docker',
        ],
        'site_author' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.site_author',
            'default' => 'Forum Administrator',
        ],
        'assets_dir' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.assets_dir',
            'default' => 'assets',
        ],
        'themes_dir' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.themes_dir',
            'default' => 'themes',
        ],
        'demo_mode' => [
            'type' => 'boolean',
            'label' => 'admin.modules.settings.demo_mode',
            'default' => false,
        ],
        'custom_404_title' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.custom_404_title',
            'default' => '404 - Sayfa Bulunamadı',
        ],
        'custom_404_content' => [
            'type' => 'textarea',
            'label' => 'admin.modules.settings.custom_404_content',
            'default' => 'Aradığınız sayfa mevcut değil veya başka bir adrese taşınmış olabilir.',
        ],
        'custom_404_css' => [
            'type' => 'textarea',
            'label' => 'admin.modules.settings.custom_404_css',
            'default' => '',
        ],
        'registration_open' => [
            'type' => 'boolean',
            'label' => 'admin.modules.settings.registration_open',
            'default' => true,
        ],
        'registration_closed_reason' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.registration_reason',
            'default' => 'User registration is temporarily closed for maintenance.',
        ],
        'maintenance_mode' => [
            'type' => 'boolean',
            'label' => 'admin.modules.settings.maintenance_mode',
            'default' => false,
        ],
        'maintenance_mode_reason' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.maintenance_reason',
            'default' => 'The forum is currently undergoing scheduled system upgrades.',
        ],
        'threads_per_page' => [
            'type' => 'number',
            'label' => 'admin.modules.settings.threads_per_page',
            'default' => 20,
        ],
    ];

    private ?Connection $connection;

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection;
    }

    public function getSchema(): array
    {
        $dbSettings = $this->loadFromDb();
        $result = [];

        foreach (self::$schema as $key => $meta) {
            $val = $dbSettings[$key] ?? Config::get("settings.{$key}", $meta['default']);
            if ($meta['type'] === 'boolean') {
                $val = (bool) filter_var($val, FILTER_VALIDATE_BOOLEAN);
            } elseif ($meta['type'] === 'number') {
                $val = (int) $val;
            }

            $result[$key] = array_merge($meta, [
                'key' => $key,
                'value' => $val,
            ]);
        }
        return $result;
    }

    public function getSetting(string $key, mixed $default = null): mixed
    {
        $dbSettings = $this->loadFromDb();
        if (isset($dbSettings[$key])) {
            return $dbSettings[$key];
        }

        $metaDefault = self::$schema[$key]['default'] ?? $default;
        return Config::get("settings.{$key}", $metaDefault);
    }

    public function updateSetting(string $key, mixed $value): void
    {
        if (!isset(self::$schema[$key])) {
            return;
        }

        $stringValue = is_bool($value) ? ($value ? '1' : '0') : (string)$value;
        Config::set("settings.{$key}", $value);

        try {
            $pdo = $this->getPdo();
            if ($pdo !== null) {
                $driver = method_exists($pdo, 'getAttribute') ? $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) : 'sqlite';
                if ($driver === 'sqlite') {
                    $stmt = $pdo->prepare("INSERT OR REPLACE INTO system_settings (key_name, value_text, updated_at) VALUES (:key, :val, :updated)");
                } else {
                    $stmt = $pdo->prepare("INSERT INTO system_settings (key_name, value_text, updated_at) VALUES (:key, :val, :updated) ON DUPLICATE KEY UPDATE value_text = VALUES(value_text), updated_at = VALUES(updated_at)");
                }
                $stmt->execute([
                    'key' => $key,
                    'val' => $stringValue,
                    'updated' => date('Y-m-d H:i:s'),
                ]);
            }
        } catch (Throwable) {
            // Memory / test fallback
        }
    }

    public function saveSettings(array $data): void
    {
        foreach (self::$schema as $key => $meta) {
            if ($meta['type'] === 'boolean') {
                $val = isset($data[$key]) && ($data[$key] === '1' || $data[$key] === 'on' || $data[$key] === true);
            } else {
                $val = $data[$key] ?? $meta['default'];
            }
            $this->updateSetting($key, $val);
        }
    }

    private function loadFromDb(): array
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }

        $cached = [];
        try {
            $pdo = $this->getPdo();
            if ($pdo !== null) {
                $stmt = $pdo->query("SELECT key_name, value_text FROM system_settings");
                if ($stmt !== false) {
                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        $cached[$row['key_name']] = $row['value_text'];
                    }
                }
            }
        } catch (Throwable) {
            // Table might not exist in tests or unmigrated state
        }
        return $cached;
    }

    private function getPdo(): ?PDO
    {
        if ($this->connection !== null) {
            return $this->connection->getPdo();
        }
        if (function_exists('app') && app()->has(Connection::class)) {
            return app()->get(Connection::class)->getPdo();
        }
        return null;
    }
}
