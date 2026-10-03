<?php

declare(strict_types=1);

return [
    'allowed_jobs' => [
        \App\Queue\Jobs\DeliverWebhookJob::class,
        \App\Queue\Jobs\DispatchWebhookJob::class,
        \App\Queue\Jobs\GenerateSitemapJob::class,
        \App\Queue\Jobs\IndexNowPublisherJob::class,
        \App\Queue\Jobs\IndexThreadInSearchJob::class,
        \App\Queue\Jobs\ProcessMediaUploadJob::class,
        \App\Queue\Jobs\SendEmailNotificationJob::class,
        \App\Queue\Jobs\SendMailJob::class,
        \App\Queue\Jobs\SendDigestJob::class,
    ],
    'default' => $_ENV['QUEUE_DRIVER'] ?? 'redis',
    'connections' => [
        'sync' => [
            'driver' => 'sync',
        ],
        'redis' => [
            'driver' => 'redis',
            'queue' => 'default',
            'retry_after' => 90,
        ]
    ],
    'failed' => [
        'table' => 'failed_jobs',
    ]
];
