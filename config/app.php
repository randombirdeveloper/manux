<?php

declare(strict_types=1);

return [
    'name' => $_ENV['APP_NAME'] ?? 'Enterprise Forum Framework',
    'env' => $_ENV['APP_ENV'] ?? 'production',
    'debug' => (bool)($_ENV['APP_DEBUG'] ?? false),
    'url' => $_ENV['APP_URL'] ?? 'http://localhost:8080',
    'key' => $_ENV['APP_KEY'] ?? '',
    'timezone' => 'UTC',
    'locale' => 'en',
    'fallback_locale' => 'en',
];
