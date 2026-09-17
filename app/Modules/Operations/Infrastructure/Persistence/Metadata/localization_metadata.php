<?php

declare(strict_types=1);

return [
    'App\\Domain\\Entities\\LocalizationPolicy' => [
        'table' => 'localization_policies',
        'primary_key' => 'id',
        'version' => null,
        'soft_delete' => null,
        'columns' => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'tenant_id' => [
                'name' => 'tenant_id',
                'type' => 'string',
                'nullable' => false,
            ],
            'revision' => [
                'name' => 'revision',
                'type' => 'integer',
                'nullable' => false,
            ],
            'schema_version' => [
                'name' => 'schema_version',
                'type' => 'integer',
                'nullable' => false,
            ],
            'url_behavior_version' => [
                'name' => 'url_behavior_version',
                'type' => 'string',
                'nullable' => false,
            ],
            'url_mode' => [
                'name' => 'url_mode',
                'type' => 'string',
                'nullable' => false,
            ],
            'url_fixed_locale' => [
                'name' => 'url_fixed_locale',
                'type' => 'string',
                'nullable' => false,
            ],
            'url_prefix_mode' => [
                'name' => 'url_prefix_mode',
                'type' => 'string',
                'nullable' => false,
            ],
            'url_default_locale' => [
                'name' => 'url_default_locale',
                'type' => 'string',
                'nullable' => false,
            ],
            'url_catalog_revision' => [
                'name' => 'url_catalog_revision',
                'type' => 'string',
                'nullable' => false,
            ],
            'date_behavior_version' => [
                'name' => 'date_behavior_version',
                'type' => 'string',
                'nullable' => false,
            ],
            'date_mode' => [
                'name' => 'date_mode',
                'type' => 'string',
                'nullable' => false,
            ],
            'date_fixed_locale' => [
                'name' => 'date_fixed_locale',
                'type' => 'string',
                'nullable' => false,
            ],
            'date_locale_map' => [
                'name' => 'date_locale_map',
                'type' => 'string',
                'nullable' => true,
            ],
            'date_style' => [
                'name' => 'date_style',
                'type' => 'string',
                'nullable' => false,
            ],
            'date_numeric_pattern' => [
                'name' => 'date_numeric_pattern',
                'type' => 'string',
                'nullable' => false,
            ],
            'date_hour_cycle' => [
                'name' => 'date_hour_cycle',
                'type' => 'string',
                'nullable' => false,
            ],
            'date_show_seconds' => [
                'name' => 'date_show_seconds',
                'type' => 'bool',
                'nullable' => false,
            ],
            'date_english_ordinal' => [
                'name' => 'date_english_ordinal',
                'type' => 'bool',
                'nullable' => false,
            ],
            'date_timezone' => [
                'name' => 'date_timezone',
                'type' => 'string',
                'nullable' => false,
            ],
            'date_relative_window' => [
                'name' => 'date_relative_window',
                'type' => 'string',
                'nullable' => false,
            ],
            'admin_inherit_date' => [
                'name' => 'admin_inherit_date',
                'type' => 'bool',
                'nullable' => false,
            ],
            'admin_date_profile' => [
                'name' => 'admin_date_profile',
                'type' => 'string',
                'nullable' => true,
            ],
            'updated_by' => [
                'name' => 'updated_by',
                'type' => 'integer',
                'nullable' => true,
            ],
            'updated_at' => [
                'name' => 'updated_at',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
    'App\\Domain\\Entities\\RouteAlias' => [
        'table' => 'route_aliases',
        'primary_key' => 'id',
        'version' => null,
        'soft_delete' => null,
        'columns' => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'tenant_id' => [
                'name' => 'tenant_id',
                'type' => 'string',
                'nullable' => false,
            ],
            'http_method' => [
                'name' => 'http_method',
                'type' => 'string',
                'nullable' => false,
            ],
            'source_path_pattern' => [
                'name' => 'source_path_pattern',
                'type' => 'string',
                'nullable' => false,
            ],
            'target_route_name' => [
                'name' => 'target_route_name',
                'type' => 'string',
                'nullable' => false,
            ],
            'source_locale' => [
                'name' => 'source_locale',
                'type' => 'string',
                'nullable' => true,
            ],
            'created_revision' => [
                'name' => 'created_revision',
                'type' => 'integer',
                'nullable' => false,
            ],
            'is_active' => [
                'name' => 'is_active',
                'type' => 'bool',
                'nullable' => false,
            ],
            'created_at' => [
                'name' => 'created_at',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
];
