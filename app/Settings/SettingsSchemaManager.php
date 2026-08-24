<?php

declare(strict_types=1);

namespace App\Settings;

use App\Core\Config;

class SettingsSchemaManager
{
    private static array $schema = [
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
        'overview_widget_enabled' => [
            'type' => 'boolean',
            'label' => 'admin.modules.settings.overview_enabled',
            'default' => true,
        ],
    ];

    public function getSchema(): array
    {
        $result = [];
        foreach (self::$schema as $key => $meta) {
            $result[$key] = array_merge($meta, [
                'key' => $key,
                'value' => Config::get("settings.{$key}", $meta['default']),
            ]);
        }
        return $result;
    }

    public function updateSetting(string $key, mixed $value): void
    {
        if (isset(self::$schema[$key])) {
            Config::set("settings.{$key}", $value);
        }
    }
}
