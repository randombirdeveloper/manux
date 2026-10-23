<?php

declare(strict_types=1);

namespace App\Security;

use App\Core\Config;
use Psr\Http\Message\ServerRequestInterface;

final class ClientIpResolver implements ClientIpResolverInterface
{
    private array $trustedProxies;
    private array $trustedHeaders;

    public function __construct(?array $trustedProxies = null, ?array $trustedHeaders = null)
    {
        $this->trustedProxies = $trustedProxies ?? (array)Config::get('security.trusted_proxies', [
            '127.0.0.1',
            '::1',
            '10.0.0.0/8',
            '172.16.0.0/12',
            '192.168.0.0/16',
        ]);
        $this->trustedHeaders = $trustedHeaders ?? (array)Config::get('security.trusted_headers', [
            'x-forwarded-for',
            'x-real-ip',
        ]);
    }

    public function resolve(ServerRequestInterface $request): string
    {
        $serverParams = $request->getServerParams();
        $remoteAddr = (string)($serverParams['REMOTE_ADDR'] ?? '127.0.0.1');

        if (!$this->isTrustedProxy($remoteAddr)) {
            return $remoteAddr;
        }

        foreach ($this->trustedHeaders as $header) {
            $headerValue = $request->getHeaderLine($header);
            if ($headerValue === '') {
                continue;
            }

            if (strtolower($header) === 'x-forwarded-for') {
                $ips = array_map('trim', explode(',', $headerValue));
                $firstValid = null;
                foreach (array_reverse($ips) as $candidate) {
                    if (!$this->isValidIp($candidate)) {
                        continue;
                    }
                    $firstValid ??= $candidate;
                    if (!$this->isTrustedProxy($candidate)) {
                        return $candidate;
                    }
                }
                if ($firstValid !== null) {
                    return $firstValid;
                }
            } elseif ($this->isValidIp($headerValue)) {
                return $headerValue;
            }
        }

        return $remoteAddr;
    }

    public function isTrustedProxy(string $ip): bool
    {
        if ($ip === '') {
            return false;
        }

        foreach ($this->trustedProxies as $trusted) {
            $trusted = trim((string)$trusted);
            if ($trusted === '') {
                continue;
            }

            if ($trusted === '*') {
                return true;
            }

            if (str_contains($trusted, '/')) {
                if ($this->matchesCidr($ip, $trusted)) {
                    return true;
                }
            } elseif ($ip === $trusted) {
                return true;
            }
        }

        return false;
    }

    private function isValidIp(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP) !== false;
    }

    private function matchesCidr(string $ip, string $cidr): bool
    {
        [$subnet, $mask] = explode('/', $cidr, 2);
        if (!$this->isValidIp($ip) || !$this->isValidIp($subnet)) {
            return false;
        }

        $ipLong = ip2long($ip);
        $subnetLong = ip2long($subnet);
        if ($ipLong === false || $subnetLong === false) {
            return false;
        }

        $maskInt = (int)$mask;
        if ($maskInt < 0 || $maskInt > 32) {
            return false;
        }

        if ($maskInt === 0) {
            return true;
        }

        $bitmask = ~((1 << (32 - $maskInt)) - 1);
        return ($ipLong & $bitmask) === ($subnetLong & $bitmask);
    }
}
