<?php

declare(strict_types=1);

namespace App\Webhooks;

use Closure;
use InvalidArgumentException;

final class WebhookTargetValidator
{
    public function __construct(private readonly ?Closure $resolver = null)
    {
    }

    public function validate(string $url): array
    {
        $parts = parse_url($url);
        if (!is_array($parts)
            || strtolower((string)($parts['scheme'] ?? '')) !== 'https'
            || !isset($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])
            || (isset($parts['port']) && (int)$parts['port'] !== 443)
        ) {
            throw new InvalidArgumentException(__('errors.webhook_target_rejected'));
        }

        $host = trim(strtolower(rtrim((string)$parts['host'], '.')), '[]');
        if ($host === '' || $host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local')) {
            throw new InvalidArgumentException(__('errors.webhook_target_rejected'));
        }

        $addresses = filter_var($host, FILTER_VALIDATE_IP) !== false ? [$host] : $this->resolve($host);
        if ($addresses === []) {
            throw new InvalidArgumentException(__('errors.webhook_target_rejected'));
        }

        foreach ($addresses as $address) {
            if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                throw new InvalidArgumentException(__('errors.webhook_target_rejected'));
            }
        }

        return ['url' => $url, 'host' => $host, 'ip' => $addresses[0]];
    }

    private function resolve(string $host): array
    {
        if ($this->resolver !== null) {
            $resolved = ($this->resolver)($host);
            return array_values(array_unique(array_filter((array)$resolved, 'is_string')));
        }

        $records = @dns_get_record($host, DNS_A | DNS_AAAA);
        if (!is_array($records)) {
            return [];
        }

        $addresses = [];
        foreach ($records as $record) {
            $address = $record['ip'] ?? $record['ipv6'] ?? null;
            if (is_string($address)) {
                $addresses[] = $address;
            }
        }

        return array_values(array_unique($addresses));
    }
}
