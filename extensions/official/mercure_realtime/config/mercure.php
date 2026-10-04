<?php

declare(strict_types=1);

return [
    'enabled' => filter_var($_ENV['MERCURE_ENABLED'] ?? false, FILTER_VALIDATE_BOOL),
    'url' => $_ENV['MERCURE_URL'] ?? 'http://127.0.0.1:3000/.well-known/mercure',
    'public_url' => $_ENV['MERCURE_PUBLIC_URL'] ?? 'http://127.0.0.1:3000/.well-known/mercure',
    'secret' => $_ENV['MERCURE_JWT_SECRET'] ?? '',
    'allow_insecure' => filter_var($_ENV['MERCURE_ALLOW_INSECURE'] ?? false, FILTER_VALIDATE_BOOL),
];
