<?php

declare(strict_types=1);

return [
    'App\\Plugins\\AiAssistantPlugin\\Entities\\AiSummary' => [
        "table" => 'ai_summaries',
        "primary_key" => 'id',
        "version" => null,
        "soft_delete" => null,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'thread_id' => [
                'name' => 'thread_id',
                'type' => 'int',
                'nullable' => false,
            ],
            'requested_by' => [
                'name' => 'requested_by',
                'type' => 'int',
                'nullable' => false,
            ],
            'provider' => [
                'name' => 'provider',
                'type' => 'string',
                'nullable' => false,
            ],
            'model' => [
                'name' => 'model',
                'type' => 'string',
                'nullable' => false,
            ],
            'summary' => [
                'name' => 'summary',
                'type' => 'string',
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
    'App\\Domain\\Entities\\AiSummary' => [
        "table" => 'ai_summaries',
        "primary_key" => 'id',
        "version" => null,
        "soft_delete" => null,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'thread_id' => [
                'name' => 'thread_id',
                'type' => 'int',
                'nullable' => false,
            ],
            'requested_by' => [
                'name' => 'requested_by',
                'type' => 'int',
                'nullable' => false,
            ],
            'provider' => [
                'name' => 'provider',
                'type' => 'string',
                'nullable' => false,
            ],
            'model' => [
                'name' => 'model',
                'type' => 'string',
                'nullable' => false,
            ],
            'summary' => [
                'name' => 'summary',
                'type' => 'string',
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
];
