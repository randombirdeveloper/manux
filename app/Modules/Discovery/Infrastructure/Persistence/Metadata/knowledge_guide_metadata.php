<?php

declare(strict_types=1);

return [
    'App\\Domain\\Entities\\KnowledgeGuide' => [
        'table' => 'knowledge_guides',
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
                'nullable' => false,
            ],
            'author_id' => [
                'name' => 'author_id',
                'type' => 'integer',
                'nullable' => false,
            ],
            'source_thread_id' => [
                'name' => 'source_thread_id',
                'type' => 'integer',
                'nullable' => true,
            ],
            'source_post_id' => [
                'name' => 'source_post_id',
                'type' => 'integer',
                'nullable' => true,
            ],
            'content_locale' => [
                'name' => 'content_locale',
                'type' => 'string',
                'nullable' => false,
            ],
            'current_published_revision_id' => [
                'name' => 'current_published_revision_id',
                'type' => 'integer',
                'nullable' => true,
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
    'App\\Domain\\Entities\\KnowledgeGuideRevision' => [
        'table' => 'knowledge_guide_revisions',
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
            'guide_id' => [
                'name' => 'guide_id',
                'type' => 'integer',
                'nullable' => false,
            ],
            'revision_number' => [
                'name' => 'revision_number',
                'type' => 'integer',
                'nullable' => false,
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
            'summary' => [
                'name' => 'summary',
                'type' => 'text',
                'nullable' => false,
            ],
            'body' => [
                'name' => 'body',
                'type' => 'text',
                'nullable' => false,
            ],
            'author_id' => [
                'name' => 'author_id',
                'type' => 'integer',
                'nullable' => false,
            ],
            'reviewed_by' => [
                'name' => 'reviewed_by',
                'type' => 'integer',
                'nullable' => true,
            ],
            'review_notes' => [
                'name' => 'review_notes',
                'type' => 'text',
                'nullable' => true,
            ],
            'status' => [
                'name' => 'status',
                'type' => 'int',
                'nullable' => false,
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
];
