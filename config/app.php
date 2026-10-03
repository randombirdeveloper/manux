<?php

declare(strict_types=1);

if (!defined('APP_NAME')) {
    define('APP_NAME', 'Manux');
}

return [
    'name' => $_ENV['APP_NAME'] ?? APP_NAME,
    'env' => $_ENV['APP_ENV'] ?? 'production',
    'debug' => \App\Core\Env::bool('APP_DEBUG', false),
    'url' => $_ENV['APP_URL'] ?? 'http://localhost:8080',
    'key' => $_ENV['APP_KEY'] ?? '',
    'timezone' => 'UTC',
    'locale' => $_ENV['APP_LOCALE'] ?? 'tr',
    'fallback_locale' => 'en',
    'supported_locales' => ['tr', 'en', 'de'],
];
