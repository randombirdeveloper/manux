<?php

declare(strict_types=1);

return [
    'App\\Plugins\\UserBlockPlugin\\Entities\\UserBlock' => [
        "table" => 'user_blocks',
        "primary_key" => 'id',
        "version" => NULL,
        "soft_delete" => NULL,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'blocker_id' => [
                'name' => 'blocker_id',
                'type' => 'int',
                'nullable' => false,
            ],
            'blocked_id' => [
                'name' => 'blocked_id',
                'type' => 'int',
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
