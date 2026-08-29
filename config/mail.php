<?php

declare(strict_types=1);

return [
    'driver' => strtolower((string)($_ENV['MAIL_DRIVER'] ?? 'disabled')),
    'smtp' => [
        'host' => (string)($_ENV['MAIL_HOST'] ?? ''),
        'port' => (int)($_ENV['MAIL_PORT'] ?? 0),
        'username' => (string)($_ENV['MAIL_USERNAME'] ?? ''),
        'password' => (string)($_ENV['MAIL_PASSWORD'] ?? ''),
        'encryption' => (string)($_ENV['MAIL_ENCRYPTION'] ?? ''),
        'from_address' => (string)($_ENV['MAIL_FROM_ADDRESS'] ?? ''),
        'from_name' => (string)($_ENV['MAIL_FROM_NAME'] ?? ($_ENV['APP_NAME'] ?? '')),
    ],
];
