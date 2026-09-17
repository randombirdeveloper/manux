<?php

declare(strict_types=1);

return [
    'App\\Domain\\Entities\\ForumLayoutRevision' => [
        'table' => 'forum_layout_revisions',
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
            'theme_name' => [
                'name' => 'theme_name',
                'type' => 'string',
                'nullable' => false,
            ],
            'mode' => [
                'name' => 'mode',
                'type' => 'string',
                'nullable' => false,
            ],
            'version' => [
                'name' => 'version',
                'type' => 'integer',
                'nullable' => false,
            ],
            'author_id' => [
                'name' => 'author_id',
                'type' => 'integer',
                'nullable' => false,
            ],
            'note' => [
                'name' => 'note',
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
