<?php

declare(strict_types=1);

return [
    'App\\Domain\\Entities\\PendingEmailChange' => [
        'table' => 'pending_email_changes',
        'primary_key' => 'id',
        'version' => null,
        'soft_delete' => null,
        'columns' => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'user_id' => [
                'name' => 'user_id',
                'type' => 'integer',
                'nullable' => false,
            ],
            'new_email' => [
                'name' => 'new_email',
                'type' => 'string',
                'nullable' => false,
            ],
            'token_hash' => [
                'name' => 'token_hash',
                'type' => 'string',
                'nullable' => false,
            ],
            'expires_at' => [
                'name' => 'expires_at',
                'type' => 'string',
                'nullable' => false,
            ],
            'created_at' => [
                'name' => 'created_at',
                'type' => 'string',
                'nullable' => false,
            ],
            'used_at' => [
                'name' => 'used_at',
                'type' => 'string',
                'nullable' => true,
            ],
        ],
    ],
];
