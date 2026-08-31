<?php

declare(strict_types=1);

return [
    'default' => $_ENV['DB_CONNECTION'] ?? 'mariadb',
    'connections' => [
        'mariadb' => [
            'driver' => 'mariadb',
            'host' => $_ENV['DB_HOST'] ?? getenv('DB_HOST') ?: '127.0.0.1',
            'port' => (int)($_ENV['DB_PORT'] ?? getenv('DB_PORT') ?: 3306),
            'database' => $_ENV['DB_DATABASE'] ?? getenv('DB_DATABASE') ?: 'manux',
            'username' => $_ENV['DB_USERNAME'] ?? getenv('DB_USERNAME') ?: 'forum_user',
            'password' => $_ENV['DB_PASSWORD'] ?? getenv('DB_PASSWORD') ?: 'forum_secret',
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
        ],
        'sqlite' => [
            'driver' => 'sqlite',
            'database' => $_ENV['DB_DATABASE'] ?? __DIR__ . '/../storage/database.sqlite',
            'prefix' => '',
        ]
    ]
];
