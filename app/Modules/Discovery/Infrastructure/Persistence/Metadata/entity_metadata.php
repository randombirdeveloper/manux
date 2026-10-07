<?php

declare(strict_types=1);

return array_merge(
    [
    'App\\Domain\\Entities\\SearchQueryLog' => [
        "table" => 'search_query_logs',
        "primary_key" => 'id',
        "version" => null,
        "soft_delete" => null,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'index_name' => [
                'name' => 'index_name',
                'type' => 'string',
                'nullable' => false,
            ],
            'query' => [
                'name' => 'query',
                'type' => 'string',
                'nullable' => false,
            ],
            'result_count' => [
                'name' => 'result_count',
                'type' => 'int',
                'nullable' => false,
            ],
            'searched_at' => [
                'name' => 'searched_at',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
    'App\\Domain\\Entities\\Announcement' => [
        "table" => 'announcements',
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
            'content' => [
                'name' => 'content',
                'type' => 'string',
                'nullable' => false,
            ],
            'type' => [
                'name' => 'type',
                'type' => 'string',
                'nullable' => false,
            ],
            'target_audience' => [
                'name' => 'target_audience',
                'type' => 'string',
                'nullable' => false,
            ],
            'is_dismissable' => [
                'name' => 'is_dismissable',
                'type' => 'int',
                'nullable' => false,
            ],
            'is_active' => [
                'name' => 'is_active',
                'type' => 'int',
                'nullable' => false,
            ],
            'start_date' => [
                'name' => 'start_date',
                'type' => 'string',
                'nullable' => true,
            ],
            'end_date' => [
                'name' => 'end_date',
                'type' => 'string',
                'nullable' => true,
            ],
            'publication_status' => [
                'name' => 'publication_status',
                'type' => 'string',
                'nullable' => false,
            ],
            'publish_at' => [
                'name' => 'publish_at',
                'type' => 'string',
                'nullable' => true,
            ],
            'published_at' => [
                'name' => 'published_at',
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
],
    \App\Core\FileLoader::load('metadata.discovery.features'),
    \App\Core\FileLoader::load('metadata.discovery.saved_searches'),
    \App\Core\FileLoader::load('metadata.discovery.knowledge_guide')
);
