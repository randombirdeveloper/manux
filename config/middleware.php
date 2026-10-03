<?php

declare(strict_types=1);

return [
    'global' => [
        App\Http\Middlewares\ErrorHandlingMiddleware::class,
        App\Http\Middlewares\CorsMiddleware::class,
        App\Http\Middlewares\DebugToolbarMiddleware::class,
        App\Http\Middlewares\RequestIdMiddleware::class,
        App\Http\Middlewares\TracingMiddleware::class,
        App\Http\Middlewares\TenantContextMiddleware::class,
        App\Http\Middlewares\LocaleMiddleware::class,
        App\Http\Middlewares\RouteAliasMiddleware::class,
        App\Http\Middlewares\HttpCacheMiddleware::class,
        App\Http\Middlewares\HtmxMiddleware::class,
        App\Http\Middlewares\SecurityHeadersMiddleware::class,
        App\Http\Middlewares\SecuritySessionMiddleware::class,
        App\Http\Middlewares\RememberLoginMiddleware::class,
        App\Http\Middlewares\DemoModeMiddleware::class,
        App\Http\Middlewares\MaintenanceMiddleware::class,
        App\Http\Middlewares\CsrfMiddleware::class,
        App\Http\Middlewares\RateLimiterMiddleware::class,
        App\Http\Middlewares\IdempotencyMiddleware::class,
    ],
];
