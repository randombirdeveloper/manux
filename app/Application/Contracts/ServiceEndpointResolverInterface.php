<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface ServiceEndpointResolverInterface
{
    public function resolve(string $serviceKey, ?int $tenantId = null, array $params = []): string;

    public function validateUrlSecurity(string $url, bool $allowHttpForLocal = false): bool;
}
