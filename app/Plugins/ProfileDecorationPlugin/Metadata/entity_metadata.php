<?php

declare(strict_types=1);

return [
    'App\\Plugins\\ProfileDecorationPlugin\\Entities\\AvatarFrame' => [
        "table" => 'avatar_frames',
        "primary_key" => 'id',
        "version" => null,
        "soft_delete" => null,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'name' => [
                'name' => 'name',
                'type' => 'string',
                'nullable' => false,
            ],
            'asset_path' => [
                'name' => 'asset_path',
                'type' => 'string',
                'nullable' => false,
            ],
            'css_class' => [
                'name' => 'css_class',
                'type' => 'string',
                'nullable' => true,
            ],
            'min_reputation' => [
                'name' => 'min_reputation',
                'type' => 'int',
                'nullable' => false,
            ],
            'role_id' => [
                'name' => 'role_id',
                'type' => 'int',
                'nullable' => true,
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
