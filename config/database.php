<?php

declare(strict_types=1);

use App\Core\Env;

return [
    'default' => Env::string('DB_CONNECTION', 'mariadb'),
    'fetch_mode' => PDO::FETCH_ASSOC,
    'statement_cache_size' => Env::int('DB_STATEMENT_CACHE_SIZE', 50),
    'connections' => [
        'mariadb' => [
            'driver' => 'mariadb',
            'host' => Env::string('DB_HOST', '127.0.0.1'),
            'port' => Env::int('DB_PORT', 3306),
            'database' => Env::string('DB_DATABASE', 'manux'),
            'username' => Env::string('DB_USERNAME', 'forum_user'),
            'password' => Env::string('DB_PASSWORD', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'persistent' => Env::bool('DB_PERSISTENT', false),
            'emulate_prepares' => false,
            'statement_cache_size' => Env::int('DB_STATEMENT_CACHE_SIZE', 50),
            'read' => [
                'host' => Env::string('DB_READ_HOST', Env::string('DB_HOST', '127.0.0.1')),
                'port' => Env::int('DB_READ_PORT', Env::int('DB_PORT', 3306)),
                'username' => Env::string('DB_READ_USERNAME', Env::string('DB_USERNAME', 'forum_user')),
                'password' => Env::string('DB_READ_PASSWORD', Env::string('DB_PASSWORD', '')),
            ],
            'write' => [
                'host' => Env::string('DB_WRITE_HOST', Env::string('DB_HOST', '127.0.0.1')),
                'port' => Env::int('DB_WRITE_PORT', Env::int('DB_PORT', 3306)),
                'username' => Env::string('DB_WRITE_USERNAME', Env::string('DB_USERNAME', 'forum_user')),
                'password' => Env::string('DB_WRITE_PASSWORD', Env::string('DB_PASSWORD', '')),
            ],
        ],
        'mysql' => [
            'driver' => 'mysql',
            'host' => Env::string('DB_HOST', '127.0.0.1'),
            'port' => Env::int('DB_PORT', 3306),
            'database' => Env::string('DB_DATABASE', 'manux'),
            'username' => Env::string('DB_USERNAME', 'forum_user'),
            'password' => Env::string('DB_PASSWORD', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'persistent' => Env::bool('DB_PERSISTENT', false),
            'emulate_prepares' => false,
            'statement_cache_size' => Env::int('DB_STATEMENT_CACHE_SIZE', 50),
            'read' => [
                'host' => Env::string('DB_READ_HOST', Env::string('DB_HOST', '127.0.0.1')),
                'port' => Env::int('DB_READ_PORT', Env::int('DB_PORT', 3306)),
                'username' => Env::string('DB_READ_USERNAME', Env::string('DB_USERNAME', 'forum_user')),
                'password' => Env::string('DB_READ_PASSWORD', Env::string('DB_PASSWORD', '')),
            ],
            'write' => [
                'host' => Env::string('DB_WRITE_HOST', Env::string('DB_HOST', '127.0.0.1')),
                'port' => Env::int('DB_WRITE_PORT', Env::int('DB_PORT', 3306)),
                'username' => Env::string('DB_WRITE_USERNAME', Env::string('DB_USERNAME', 'forum_user')),
                'password' => Env::string('DB_WRITE_PASSWORD', Env::string('DB_PASSWORD', '')),
            ],
        ],
        'sqlite' => [
            'driver' => 'sqlite',
            'database' => Env::string('DB_SQLITE_DATABASE', \App\Core\Path::storage('database.sqlite')),
            'prefix' => '',
            'statement_cache_size' => Env::int('DB_STATEMENT_CACHE_SIZE', 50),
        ],
    ],
];
