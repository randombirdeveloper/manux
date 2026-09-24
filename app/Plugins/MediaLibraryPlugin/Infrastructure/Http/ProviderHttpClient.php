<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Infrastructure\Http;

use App\Application\Contracts\HttpClientInterface;
use App\Infrastructure\Http\CurlHttpClient;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaProviderCacheRepositoryInterface;
use Throwable;

class ProviderHttpClient
{
    private HttpClientInterface $httpClient;

    public function __construct(
        private ?MediaProviderCacheRepositoryInterface $cacheRepo = null,
        ?HttpClientInterface $httpClient = null
    ) {
        if ($httpClient !== null) {
            $this->httpClient = $httpClient;
        } elseif (function_exists('app') && app()->has(HttpClientInterface::class)) {
            $this->httpClient = app(HttpClientInterface::class);
        } else {
            $this->httpClient = new CurlHttpClient();
        }
    }

    public function getJson(
        string $provider,
        string $cacheKey,
        string $mediaType,
        string $url,
        array $headers = [],
        int $cacheTtl = 86400
    ): array {
        if ($this->cacheRepo !== null && $cacheTtl > 0) {
            $cached = $this->cacheRepo->get($provider, $cacheKey, $mediaType);
            if ($cached !== null) {
                return $cached->getPayload();
            }
        }

        try {
            $response = $this->httpClient->request('GET', $url, $headers, '', 10);
        } catch (Throwable $e) {
            throw new ProviderUnavailableException(__('media.errors.provider_failed') . ': ' . $e->getMessage(), 0, $e);
        }

        if ($response->statusCode === 429) {
            throw new ProviderUnavailableException(__('media.errors.provider_failed') . ' (HTTP 429 Rate Limit)');
        }

        if (!$response->isSuccessful()) {
            throw new ProviderUnavailableException(__('media.errors.provider_failed') . ' (HTTP ' . $response->statusCode . ')');
        }

        $decoded = json_decode($response->body, true);
        if (!is_array($decoded)) {
            throw new ProviderUnavailableException(__('media.errors.provider_failed') . ' (Invalid JSON)');
        }

        if ($this->cacheRepo !== null && $cacheTtl > 0) {
            $this->cacheRepo->set($provider, $cacheKey, $mediaType, $decoded, $cacheTtl);
        }

        return $decoded;
    }

    public function postJson(
        string $provider,
        string $cacheKey,
        string $mediaType,
        string $url,
        array $payload,
        array $headers = [],
        int $cacheTtl = 86400
    ): array {
        if ($this->cacheRepo !== null && $cacheTtl > 0) {
            $cached = $this->cacheRepo->get($provider, $cacheKey, $mediaType);
            if ($cached !== null) {
                return $cached->getPayload();
            }
        }

        $headers['Content-Type'] = 'application/json';
        $body = json_encode($payload) ?: '{}';

        try {
            $response = $this->httpClient->request('POST', $url, $headers, $body, 10);
        } catch (Throwable $e) {
            throw new ProviderUnavailableException(__('media.errors.provider_failed') . ': ' . $e->getMessage(), 0, $e);
        }

        if ($response->statusCode === 429) {
            throw new ProviderUnavailableException(__('media.errors.provider_failed') . ' (HTTP 429 Rate Limit)');
        }

        if (!$response->isSuccessful()) {
            throw new ProviderUnavailableException(__('media.errors.provider_failed') . ' (HTTP ' . $response->statusCode . ')');
        }

        $decoded = json_decode($response->body, true);
        if (!is_array($decoded)) {
            throw new ProviderUnavailableException(__('media.errors.provider_failed') . ' (Invalid JSON)');
        }

        if ($this->cacheRepo !== null && $cacheTtl > 0) {
            $this->cacheRepo->set($provider, $cacheKey, $mediaType, $decoded, $cacheTtl);
        }

        return $decoded;
    }
}
