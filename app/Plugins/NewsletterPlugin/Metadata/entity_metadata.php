<?php

declare(strict_types=1);

return [
    'App\\Plugins\\NewsletterPlugin\\Entities\\NewsletterCampaign' => [
        "table" => 'newsletter_campaigns',
        "primary_key" => 'id',
        "version" => NULL,
        "soft_delete" => NULL,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'subject' => [
                'name' => 'subject',
                'type' => 'string',
                'nullable' => false,
            ],
            'content' => [
                'name' => 'content',
                'type' => 'string',
                'nullable' => false,
            ],
            'target_audience' => [
                'name' => 'target_audience',
                'type' => 'string',
                'nullable' => false,
            ],
            'target_role_id' => [
                'name' => 'target_role_id',
                'type' => 'int',
                'nullable' => true,
            ],
            'total_recipients' => [
                'name' => 'total_recipients',
                'type' => 'int',
                'nullable' => false,
            ],
            'sent_count' => [
                'name' => 'sent_count',
                'type' => 'int',
                'nullable' => false,
            ],
            'status' => [
                'name' => 'status',
                'type' => 'string',
                'nullable' => false,
            ],
            'created_at' => [
                'name' => 'created_at',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
    'App\\Plugins\\NewsletterPlugin\\Entities\\NewsletterSubscriber' => [
        "table" => 'newsletter_subscribers',
        "primary_key" => 'id',
        "version" => NULL,
        "soft_delete" => NULL,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'email' => [
                'name' => 'email',
                'type' => 'string',
                'nullable' => false,
            ],
            'name' => [
                'name' => 'name',
                'type' => 'string',
                'nullable' => true,
            ],
            'token' => [
                'name' => 'token',
                'type' => 'string',
                'nullable' => false,
            ],
            'is_active' => [
                'name' => 'is_active',
                'type' => 'bool',
                'nullable' => false,
            ],
            'created_at' => [
                'name' => 'created_at',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
];
