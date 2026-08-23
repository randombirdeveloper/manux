<?php

declare(strict_types=1);

namespace App\Tenancy;

use App\Http\Psr7Request;

class TenantResolver
{
    private string $defaultTenant = 'default';

    public function resolve(Psr7Request $request): string
    {
        // 1. Check X-Tenant-ID header
        $header = $request->getHeaderLine('X-Tenant-ID');
        if (!empty($header)) {
            return preg_replace('/[^a-z0-9_-]/i', '', $header);
        }

        // 2. Check Subdomain from Host header
        $host = $request->getHeaderLine('Host');
        if ($host) {
            $parts = explode('.', parse_url("http://{$host}", PHP_URL_HOST) ?? '');
            if (count($parts) > 2) {
                $subdomain = strtolower($parts[0]);
                if ($subdomain !== 'www' && $subdomain !== 'api') {
                    return preg_replace('/[^a-z0-9_-]/i', '', $subdomain);
                }
            }
        }

        return $this->defaultTenant;
    }
}
