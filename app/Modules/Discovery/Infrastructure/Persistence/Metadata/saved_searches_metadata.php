<?php

declare(strict_types=1);

return [
    'App\\Domain\\Entities\\SavedSearch' => [
        'table' => 'saved_searches',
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
            'user_id' => [
                'name' => 'user_id',
                'type' => 'integer',
                'nullable' => false,
            ],
            'name' => [
                'name' => 'name',
                'type' => 'string',
                'nullable' => false,
            ],
            'criteria_json' => [
                'name' => 'criteria_json',
                'type' => 'text',
                'nullable' => false,
            ],
            'notify_in_app' => [
                'name' => 'notify_in_app',
                'type' => 'integer',
                'nullable' => false,
            ],
            'notify_email_digest' => [
                'name' => 'notify_email_digest',
                'type' => 'integer',
                'nullable' => false,
            ],
            'last_scanned_id' => [
                'name' => 'last_scanned_id',
                'type' => 'integer',
                'nullable' => false,
            ],
            'status' => [
                'name' => 'status',
                'type' => 'int',
                'nullable' => false,
            ],
            'revision' => [
                'name' => 'revision',
                'type' => 'integer',
                'nullable' => false,
            ],
            'created_at' => [
                'name' => 'created_at',
                'type' => 'string',
                'nullable' => false,
            ],
            'updated_at' => [
                'name' => 'updated_at',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
    'App\\Domain\\Entities\\SavedSearchMatch' => [
        'table' => 'saved_search_matches',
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
            'saved_search_id' => [
                'name' => 'saved_search_id',
                'type' => 'integer',
                'nullable' => false,
            ],
            'search_revision' => [
                'name' => 'search_revision',
                'type' => 'integer',
                'nullable' => false,
            ],
            'result_type' => [
                'name' => 'result_type',
                'type' => 'string',
                'nullable' => false,
            ],
            'result_id' => [
                'name' => 'result_id',
                'type' => 'integer',
                'nullable' => false,
            ],
            'notified_at' => [
                'name' => 'notified_at',
                'type' => 'string',
                'nullable' => true,
            ],
            'created_at' => [
                'name' => 'created_at',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
];
