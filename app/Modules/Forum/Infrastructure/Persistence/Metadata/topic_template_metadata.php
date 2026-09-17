<?php

declare(strict_types=1);

return [
    'App\\Domain\\Entities\\TopicTemplate' => [
        'table' => 'topic_templates',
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
            'category_id' => [
                'name' => 'category_id',
                'type' => 'integer',
                'nullable' => true,
            ],
            'type' => [
                'name' => 'type',
                'type' => 'string',
                'nullable' => false,
            ],
            'title' => [
                'name' => 'title',
                'type' => 'string',
                'nullable' => false,
            ],
            'template_content' => [
                'name' => 'template_content',
                'type' => 'text',
                'nullable' => false,
            ],
            'is_default' => [
                'name' => 'is_default',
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
];
