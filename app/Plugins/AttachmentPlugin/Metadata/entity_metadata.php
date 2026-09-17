<?php

declare(strict_types=1);

return [
    'App\\Plugins\\AttachmentPlugin\\Entities\\Attachment' => [
        "table" => 'attachments',
        "primary_key" => 'id',
        "version" => NULL,
        "soft_delete" => NULL,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'thread_id' => [
                'name' => 'thread_id',
                'type' => 'int',
                'nullable' => true,
            ],
            'post_id' => [
                'name' => 'post_id',
                'type' => 'int',
                'nullable' => true,
            ],
            'user_id' => [
                'name' => 'user_id',
                'type' => 'int',
                'nullable' => false,
            ],
            'file_name' => [
                'name' => 'file_name',
                'type' => 'string',
                'nullable' => false,
            ],
            'file_path' => [
                'name' => 'file_path',
                'type' => 'string',
                'nullable' => false,
            ],
            'file_size' => [
                'name' => 'file_size',
                'type' => 'int',
                'nullable' => false,
            ],
            'mime_type' => [
                'name' => 'mime_type',
                'type' => 'string',
                'nullable' => false,
            ],
            'file_hash' => [
                'name' => 'file_hash',
                'type' => 'string',
                'nullable' => false,
            ],
            'download_count' => [
                'name' => 'download_count',
                'type' => 'int',
                'nullable' => false,
            ],
            'original_name' => [
                'name' => 'original_name',
                'type' => 'string',
                'nullable' => true,
            ],
            'extension' => [
                'name' => 'extension',
                'type' => 'string',
                'nullable' => true,
            ],
            'is_image' => [
                'name' => 'is_image',
                'type' => 'int',
                'nullable' => false,
            ],
            'thumbnail_path' => [
                'name' => 'thumbnail_path',
                'type' => 'string',
                'nullable' => true,
            ],
            'sort_order' => [
                'name' => 'sort_order',
                'type' => 'int',
                'nullable' => false,
            ],
            'status' => [
                'name' => 'status',
                'type' => 'int',
                'nullable' => false,
            ],
            'updated_at' => [
                'name' => 'updated_at',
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
