<?php

declare(strict_types=1);

namespace App\Settings;

use App\Core\Config;
use App\Database\Connection;
use App\Database\MemoryPdo;
use PDO;
use Throwable;

class SettingsSchemaManager
{
    private static array $schema = [
        'site_name' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.site_name',
            'default' => 'Manux',
        ],
        'site_url' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.site_url',
            'default' => 'http://localhost:8080',
        ],
        'site_description' => [
            'type' => 'textarea',
            'label' => 'admin.modules.settings.site_description',
            'default' => '',
        ],
        'site_keywords' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.site_keywords',
            'default' => '',
        ],
        'site_author' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.site_author',
            'default' => '',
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
        'admin_route_prefix' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.admin_route_prefix',
            'default' => 'admin',
        ],
        'demo_mode' => [
            'type' => 'boolean',
            'label' => 'admin.modules.settings.demo_mode',
            'default' => false,
        ],
        'custom_404_title' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.custom_404_title',
            'default' => 'admin.login.not_found_title',
        ],
        'custom_404_content' => [
            'type' => 'textarea',
            'label' => 'admin.modules.settings.custom_404_content',
            'default' => 'admin.login.not_found_desc',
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
            'default' => 'admin.modules.settings.registration_default_reason',
        ],
        'maintenance_mode' => [
            'type' => 'boolean',
            'label' => 'admin.modules.settings.maintenance_mode',
            'default' => false,
        ],
        'maintenance_mode_reason' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.maintenance_reason',
            'default' => 'admin.modules.settings.maintenance_default_reason',
        ],
        'threads_per_page' => [
            'type' => 'number',
            'label' => 'admin.modules.settings.threads_per_page',
            'default' => 20,
        ],
        'default_member_role_id' => [
            'type' => 'role_select',
            'label' => 'admin.modules.settings.default_member_role',
            'default' => 5,
        ],
        'default_guest_role_id' => [
            'type' => 'role_select',
            'label' => 'admin.modules.settings.default_guest_role',
            'default' => 7,
        ],
        'default_banned_role_id' => [
            'type' => 'role_select',
            'label' => 'admin.modules.settings.default_banned_role',
            'default' => 6,
        ],
        'two_factor_required' => [
            'type' => 'boolean',
            'label' => 'admin.modules.settings.two_factor_required',
            'default' => false,
        ],
        'social_links_data' => [
            'type' => 'textarea',
            'label' => 'admin.modules.social.title',
            'default' => '',
        ],
        'social_github' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.social_github',
            'default' => '',
        ],
        'social_twitter' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.social_twitter',
            'default' => '',
        ],
        'social_linkedin' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.social_linkedin',
            'default' => '',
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
            } elseif (is_string($val) && (str_starts_with($val, 'admin.') || str_starts_with($val, 'messages.')) && function_exists('__')) {
                $translated = __($val);
                if ($translated !== $val) {
                    $val = $translated;
                }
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
        $val = $dbSettings[$key] ?? null;

        if ($val === null) {
            $metaDefault = self::$schema[$key]['default'] ?? $default;
            if ($key === 'site_name' && defined('APP_NAME')) {
                $metaDefault = APP_NAME;
            }
            $val = Config::get("settings.{$key}", $metaDefault);
        }

        // Dynamic slug fallback for default role settings if database contains roles
        $roleSlugMap = [
            'default_member_role_id' => 'member',
            'default_guest_role_id' => 'guest',
            'default_banned_role_id' => 'banned',
        ];
        if (isset($roleSlugMap[$key]) && class_exists(\App\Application\Contracts\EntityStoreInterface::class)) {
            try {
                $em = app(\App\Application\Contracts\EntityStoreInterface::class);
                if ($em !== null) {
                    $slug = $roleSlugMap[$key];
                    $targetRole = $em->findOneBy(\App\Domain\Entities\Role::class, ['code' => $slug])
                        ?? $em->findOneBy(\App\Domain\Entities\Role::class, ['slug' => $slug]);
                    if ($targetRole instanceof \App\Domain\Entities\Role && $targetRole->id !== null) {
                        // Check if current $val matches a role with different slug
                        $currentRole = $this->findRoleById($em, (int)$val);
                        if ($currentRole === null || ($currentRole->slug !== $slug && $currentRole->code !== $slug && $dbSettings[$key] === null)) {
                            return (int)$targetRole->id;
                        }
                    }
                }
            } catch (\Throwable $e) {
                // Fallback to scalar $val
            }
        }

        if (is_string($val) && str_starts_with($val, 'admin.') && function_exists('__')) {
            $translated = __($val);
            if ($translated !== $val) {
                return $translated;
            }
        }

        return $val;
    }

    private function findRoleById(mixed $em, int $id): ?\App\Domain\Entities\Role
    {
        if ($id <= 0) return null;
        try {
            return $em->find(\App\Domain\Entities\Role::class, $id);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public static ?array $dbCache = null;

    public function updateSetting(string $key, mixed $value): void
    {
        self::$dbCache = null;
        $stringValue = is_bool($value) ? ($value ? '1' : '0') : (string)$value;
        Config::set("settings.{$key}", $value);

        $pdo = $this->getPdo();
        if ($pdo !== null) {
            $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
            if ($driver === 'sqlite') {
                $stmt = $pdo->prepare("INSERT OR REPLACE INTO system_settings (key_name, value_text, updated_at) VALUES (:key, :val, :updated)");
            } else {
                $stmt = $pdo->prepare("INSERT INTO system_settings (key_name, value_text, updated_at) VALUES (:key, :val, :updated) ON DUPLICATE KEY UPDATE value_text = VALUES(value_text), updated_at = VALUES(updated_at)");
            }
            if ($stmt !== false) {
                $stmt->execute([
                    'key' => $key,
                    'val' => $stringValue,
                    'updated' => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }

    public function setSetting(string $key, mixed $value): void
    {
        $this->updateSetting($key, $value);
    }

    public function updateSettings(array $data): void
    {
        foreach ($data as $key => $val) {
            $this->updateSetting($key, $val);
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
        if (self::$dbCache !== null) {
            return self::$dbCache;
        }

        self::$dbCache = [];
        $pdo = $this->getPdo();
        if ($pdo !== null) {
            $stmt = $pdo->query("SELECT key_name, value_text FROM system_settings");
            if ($stmt !== false) {
                while ($row = $stmt->fetch()) {
                    self::$dbCache[$row['key_name']] = $row['value_text'];
                }
            }
        }
        return self::$dbCache;
    }

    private function getPdo(): PDO|MemoryPdo|null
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
