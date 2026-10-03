<?php

declare(strict_types=1);

return [
    App\Providers\LoggingServiceProvider::class,
    App\Providers\CacheServiceProvider::class,
    App\Providers\MailServiceProvider::class,
    App\Providers\IntegrationServiceProvider::class,
    App\Providers\DatabaseServiceProvider::class,
    App\Providers\QueueServiceProvider::class,
    App\Providers\SearchServiceProvider::class,
    App\Providers\MonitoringServiceProvider::class,
    App\Providers\BroadcastServiceProvider::class,
    App\Providers\AuthServiceProvider::class,
    App\Providers\CqrsServiceProvider::class,
    App\Providers\SeoServiceProvider::class,
];
