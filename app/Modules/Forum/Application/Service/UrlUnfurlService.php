<?php

declare(strict_types=1);

namespace App\Modules\Forum\Application\Service;

use App\Application\Contracts\EntityStoreInterface;
use Throwable;

final class UrlUnfurlService
{
    private array $cache = [];

    public function __construct(
        private readonly ?EntityStoreInterface $entityStore = null,
        private readonly int $cacheTtlSeconds = 604800
    ) {
    }

    public function isSafePublicUrl(string $url): bool
    {
        $trimmed = trim($url);
        if ($trimmed === '' || !filter_var($trimmed, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parts = parse_url($trimmed);
        if (!is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string)($parts['scheme'] ?? ''));
        if (!in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        $host = strtolower(trim((string)($parts['host'] ?? ''), '[]'));
        if ($host === '' || in_array($host, ['localhost', '127.0.0.1', '0.0.0.0', '::1', '169.254.169.254'], true)) {
            return false;
        }

        if (str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return filter_var(
                $host,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
            ) !== false;
        }

        return true;
    }

    public function extractMetadataFromHtml(string $url, string $html, string $tenantId = 'default'): array
    {
        $meta = [
            'url' => $url,
            'title' => '',
            'description' => '',
            'image_url' => null,
            'site_name' => parse_url($url, PHP_URL_HOST) ?: '',
        ];

        if (preg_match('/<meta[^>]+property=["\']og:title["\'][^>]+content=["\']([^"\']+)["\']/i', $html, $m)
            || preg_match('/<meta[^>]+content=["\']([^"\']+)["\'][^>]+property=["\']og:title["\']/i', $html, $m)) {
            $meta['title'] = html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        } elseif (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $m)) {
            $meta['title'] = html_entity_decode(trim(strip_tags($m[1])), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        if (preg_match('/<meta[^>]+(?:property=["\']og:description["\']|name=["\']description["\'])[^>]+content=["\']([^"\']+)["\']/i', $html, $m)
            || preg_match('/<meta[^>]+content=["\']([^"\']+)["\'][^>]+(?:property=["\']og:description["\']|name=["\']description["\'])/i', $html, $m)) {
            $meta['description'] = html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        if (preg_match('/<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)["\']/i', $html, $m)
            || preg_match('/<meta[^>]+content=["\']([^"\']+)["\'][^>]+property=["\']og:image["\']/i', $html, $m)) {
            $imgUrl = trim($m[1]);
            if ($this->isSafePublicUrl($imgUrl)) {
                $meta['image_url'] = $imgUrl;
            }
        }

        if (preg_match('/<meta[^>]+property=["\']og:site_name["\'][^>]+content=["\']([^"\']+)["\']/i', $html, $m)) {
            $meta['site_name'] = html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        $hash = hash('sha256', $url);
        $this->cache[$hash] = $meta;

        if ($this->entityStore !== null && $meta['title'] !== '') {
            try {
                $nowTs = time();
                $payload = [
                    'url_hash' => $hash,
                    'url' => substr($url, 0, 500),
                    'title' => substr((string)$meta['title'], 0, 255),
                    'description' => $meta['description'],
                    'image_url' => $meta['image_url'] !== null ? substr((string)$meta['image_url'], 0, 500) : null,
                    'site_name' => substr((string)$meta['site_name'], 0, 120),
                    'fetched_at' => gmdate('Y-m-d H:i:s', $nowTs),
                    'expires_at' => gmdate('Y-m-d H:i:s', $nowTs + max(60, $this->cacheTtlSeconds)),
                    'tenant_id' => $tenantId,
                ];
                $existing = $this->entityStore->query('url_unfurl_cache')
                    ->where('url_hash', $hash)->where('tenant_id', $tenantId)->first();
                $writeQb = $this->entityStore->query('url_unfurl_cache');
                if ($writeQb instanceof \App\Database\Query\QueryBuilder) {
                    if ($existing !== null) {
                        $writeQb->where('url_hash', $hash)->where('tenant_id', $tenantId)->update($payload);
                    } else {
                        $writeQb->insert($payload);
                    }
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }

        return $meta;
    }

    public function getCachedMetadata(string $url, string $tenantId = 'default'): ?array
    {
        $hash = hash('sha256', $url);
        if (isset($this->cache[$hash])) {
            return $this->cache[$hash];
        }
        if ($this->entityStore === null) {
            return null;
        }
        try {
            $now = gmdate('Y-m-d H:i:s');
            $row = $this->entityStore->query('url_unfurl_cache')
                ->where('url_hash', $hash)->where('tenant_id', $tenantId)
                ->where('expires_at', '>=', $now)->first();
            if ($row === null) {
                return null;
            }
            $d = is_object($row) ? get_object_vars($row) : $row;
            $meta = [
                'url' => (string)($d['url'] ?? $url),
                'title' => (string)($d['title'] ?? ''),
                'description' => (string)($d['description'] ?? ''),
                'image_url' => !empty($d['image_url']) ? (string)$d['image_url'] : null,
                'site_name' => (string)($d['site_name'] ?? ''),
            ];
            $this->cache[$hash] = $meta;
            return $meta;
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return null;
        }
    }

    public function renderUnfurlCardHtml(array $metadata): string
    {
        $url = (string)($metadata['url'] ?? '');
        $title = (string)($metadata['title'] ?? '');
        if (!$this->isSafePublicUrl($url) || $title === '') {
            return '';
        }

        $payload = $metadata;
        if (empty($payload['image_url']) || !$this->isSafePublicUrl((string)$payload['image_url'])) {
            $payload['image_url'] = '';
        }

        return \App\View\UI\CardBuilder::unfurl($payload);
    }
}
