<?php

declare(strict_types=1);

return [
    'enabled' => (bool)($_ENV['TENANCY_ENABLED'] ?? true),
    'header' => 'X-Tenant-ID',
    'default_tenant' => 'default',
    'domain_mapping' => [
        'tenant1.forum.local' => 'tenant_1',
        'tenant2.forum.local' => 'tenant_2',
    ],
];
