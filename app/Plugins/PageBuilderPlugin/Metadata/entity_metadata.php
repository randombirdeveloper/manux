<?php

declare(strict_types=1);

return [
    'App\\Plugins\\PageBuilderPlugin\\Entities\\CustomPage' => [
        "table" => 'custom_pages',
        "primary_key" => 'id',
        "version" => null,
        "soft_delete" => null,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'title' => [
                'name' => 'title',
                'type' => 'string',
                'nullable' => false,
            ],
            'slug' => [
                'name' => 'slug',
                'type' => 'string',
                'nullable' => false,
            ],
            'content_json' => [
                'name' => 'content_json',
                'type' => 'string',
                'nullable' => true,
            ],
            'layout_data' => [
                'name' => 'layout_data',
                'type' => 'string',
                'nullable' => true,
            ],
            'meta_title' => [
                'name' => 'meta_title',
                'type' => 'string',
                'nullable' => true,
            ],
            'meta_description' => [
                'name' => 'meta_description',
                'type' => 'string',
                'nullable' => true,
            ],
            'meta_keywords' => [
                'name' => 'meta_keywords',
                'type' => 'string',
                'nullable' => true,
            ],
            'is_published' => [
                'name' => 'is_published',
                'type' => 'bool',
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
