<?php

declare(strict_types=1);

return [
    'rate_limit' => [
        'max_attempts' => 60,
        'decay_seconds' => 60,
    ],
    'csrf' => [
        'token_lifetime' => 3600,
        'header_name' => 'X-CSRF-TOKEN',
    ],
    'trusted_proxies' => !empty($_ENV['TRUSTED_PROXIES'])
        ? array_map('trim', explode(',', (string)$_ENV['TRUSTED_PROXIES']))
        : [
            '127.0.0.1',
            '::1',
            '10.0.0.0/8',
            '172.16.0.0/12',
            '192.168.0.0/16',
        ],
    'trusted_headers' => !empty($_ENV['TRUSTED_PROXY_HEADERS'])
        ? array_map('trim', explode(',', (string)$_ENV['TRUSTED_PROXY_HEADERS']))
        : [
            'x-forwarded-for',
            'x-real-ip',
            'x-forwarded-proto',
            'x-forwarded-port',
        ],
    'headers' => [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'SAMEORIGIN',
        'X-XSS-Protection' => '1; mode=block',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Strict-Transport-Security' => 'max-age=31536000; includeSubDomains; preload',
        'Permissions-Policy' => 'geolocation=(), microphone=(), camera=()',
        'X-Permitted-Cross-Domain-Policies' => 'none',
        'Content-Security-Policy' => "default-src 'self'; script-src 'self' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; style-src 'self' https://fonts.googleapis.com https://cdnjs.cloudflare.com https://cdn.jsdelivr.net 'sha256-47DEQpj8HBSa+/TImW+5JCeuQeRkm5NMpJWZG3hSuFU=' 'sha256-4Hp34kejS2ebnG2znG00qXJODVa0mXDBGtDnbB1o+dk='; style-src-attr 'none'; font-src 'self' data: https://fonts.gstatic.com https://cdnjs.cloudflare.com https://cdn.jsdelivr.net; img-src 'self' data: blob: https:; connect-src 'self' https: ws: wss:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self';",
    ],
];
