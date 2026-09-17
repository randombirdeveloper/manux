<?php

declare(strict_types=1);

return [
    'App\\Plugins\\TopicDraftPlugin\\Entities\\TopicDraft' => [
        "table" => 'thread_drafts',
        "primary_key" => 'id',
        "version" => NULL,
        "soft_delete" => NULL,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'user_id' => [
                'name' => 'user_id',
                'type' => 'int',
                'nullable' => false,
            ],
            'category_id' => [
                'name' => 'category_id',
                'type' => 'int',
                'nullable' => true,
            ],
            'draft_type' => [
                'name' => 'draft_type',
                'type' => 'string',
                'nullable' => false,
            ],
            'title' => [
                'name' => 'title',
                'type' => 'string',
                'nullable' => true,
            ],
            'content' => [
                'name' => 'content',
                'type' => 'string',
                'nullable' => false,
            ],
            'tenant_id' => [
                'name' => 'tenant_id',
                'type' => 'string',
                'nullable' => false,
            ],
            'target_id' => [
                'name' => 'target_id',
                'type' => 'int',
                'nullable' => true,
            ],
            'revision' => [
                'name' => 'revision',
                'type' => 'int',
                'nullable' => false,
            ],
            'status' => [
                'name' => 'status',
                'type' => 'int',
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
