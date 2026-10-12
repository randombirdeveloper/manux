<?php

declare(strict_types=1);

namespace App\Tenancy;

use App\Http\Psr7Request;

class TenantResolver
{
    private string $defaultTenant = 'default';

    public function resolve(Psr7Request $request): string
    {
        $header = $request->getHeaderLine('X-Tenant-ID') ?: $request->getHeaderLine('x-tenant-id');
        if (!empty($header)) {
            $claims = (array)$request->getAttribute('auth_claims', []);
            $claimedTenant = $claims['tenant_id'] ?? null;
            $normalizedHeader = $this->normalize($header);

            if ($claimedTenant !== null && $claimedTenant !== '') {
                $normalizedClaim = $this->normalize((string)$claimedTenant);
                if ($normalizedClaim !== $normalizedHeader) {
                    return $this->defaultTenant;
                }
            }
            return $normalizedHeader;
        }

        return $this->resolveHostTenant($request);
    }

    public function resolveHostTenant(Psr7Request $request): string
    {
        $host = $request->getHeaderLine('Host');
        if (empty($host)) {
            $parsedHost = parse_url((string)$request->getUri(), PHP_URL_HOST);
            if ($parsedHost) {
                $host = $parsedHost;
            }
        }

        if ($host) {
            $parsedUrlHost = parse_url("http://{$host}", PHP_URL_HOST);
            $hostName = is_string($parsedUrlHost) && $parsedUrlHost !== '' ? $parsedUrlHost : $host;
            $cleanHost = trim($hostName, '[]');

            if ($cleanHost === 'localhost' || filter_var($cleanHost, FILTER_VALIDATE_IP) !== false) {
                return $this->defaultTenant;
            }

            $tunnelDomains = ['ngrok-free.app', 'ngrok.io', 'ngrok.app', 'loca.lt', 'trycloudflare.com'];
            foreach ($tunnelDomains as $td) {
                if ($cleanHost === $td || str_ends_with($cleanHost, '.' . $td)) {
                    return $this->defaultTenant;
                }
            }

            $parts = explode('.', $hostName);
            if (count($parts) > 2) {
                $subdomain = strtolower($parts[0]);
                if ($subdomain !== 'www' && $subdomain !== 'api') {
                    return $this->normalize($subdomain);
                }
            }
        }

        return $this->defaultTenant;
    }

    public function normalize(string $tenant): string
    {
        $normalized = strtolower((string)preg_replace('/[^a-z0-9_-]/i', '', $tenant));
        return $normalized !== '' ? $normalized : $this->defaultTenant;
    }
}
