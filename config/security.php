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
    'headers' => [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'SAMEORIGIN',
        'X-XSS-Protection' => '1; mode=block',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Content-Security-Policy' => "default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline';",
    ],
];
