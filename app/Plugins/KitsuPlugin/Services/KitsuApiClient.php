<?php

declare(strict_types=1);

namespace App\Plugins\KitsuPlugin\Services;

use App\Application\Contracts\HttpClientInterface;
use App\Plugins\Contracts\ExternalListProviderInterface;

final class KitsuApiClient implements ExternalListProviderInterface
{
    private const BASE_URL = 'https://kitsu.io/api/edge';

    private int $rateLimitRemaining = 100;
    private int $rateLimitReset = 60;
    private ?int $retryAfter = null;

    public function __construct(
        private readonly ?HttpClientInterface $httpClient = null
    ) {
    }

    public function getProviderKey(): string
    {
        return 'kitsu';
    }

    public function getProviderName(): string
    {
        return 'Kitsu';
    }

    public function search(string $query, string $type = 'anime', int $limit = 10): array
    {
        if ($this->httpClient === null || trim($query) === '') {
            return [];
        }

        $endpoint = strtolower($type) === 'manga' ? 'manga' : 'anime';
        $url = self::BASE_URL . '/' . $endpoint . '?filter[text]=' . urlencode($query) . '&page[limit]=' . min($limit, 20);

        try {
            $response = $this->httpClient->request('GET', $url, [
                'Accept' => 'application/vnd.api+json',
                'Content-Type' => 'application/vnd.api+json',
            ], '', 8);

            $this->parseRateLimitHeaders($response->headers);

            if ($response->isSuccessful()) {
                $data = json_decode($response->body, true);
                return (array)($data['data'] ?? []);
            }
        } catch (\Throwable $e) {
            error_log($e->getMessage());
        }

        return [];
    }

    public function importUserList(string $remoteUsernameOrToken, array $options = []): array
    {
        if ($this->httpClient === null || trim($remoteUsernameOrToken) === '') {
            return [];
        }

        $userUrl = self::BASE_URL . '/users?filter[name]=' . urlencode(trim($remoteUsernameOrToken));

        try {
            $userRes = $this->httpClient->request('GET', $userUrl, [
                'Accept' => 'application/vnd.api+json',
            ], '', 8);

            $this->parseRateLimitHeaders($userRes->headers);

            if (!$userRes->isSuccessful()) {
                return [];
            }

            $userData = json_decode($userRes->body, true);
            $users = (array)($userData['data'] ?? []);
            if (empty($users)) {
                return [];
            }

            $kitsuUserId = (string)($users[0]['id'] ?? '');
            if ($kitsuUserId === '') {
                return [];
            }

            $allEntries = [];
            $offset = 0;
            $limit = 100;
            $maxItems = (int)($options['limit'] ?? 500);

            while ($offset < $maxItems) {
                $entriesUrl = self::BASE_URL . '/library-entries?filter[userId]=' . urlencode($kitsuUserId) . '&include=anime,manga&page[limit]=' . $limit . '&page[offset]=' . $offset;
                $entriesRes = $this->httpClient->request('GET', $entriesUrl, [
                    'Accept' => 'application/vnd.api+json',
                ], '', 10);

                $this->parseRateLimitHeaders($entriesRes->headers);

                if (!$entriesRes->isSuccessful()) {
                    break;
                }

                $entriesData = json_decode($entriesRes->body, true);
                $pageEntries = (array)($entriesData['data'] ?? []);
                if (empty($pageEntries)) {
                    break;
                }

                foreach ($pageEntries as $entry) {
                    $allEntries[] = $entry;
                }

                if (count($pageEntries) < $limit) {
                    break;
                }

                $offset += $limit;
            }

            return $allEntries;
        } catch (\Throwable $e) {
            error_log($e->getMessage());
        }

        return [];
    }

    public function getRateLimitStatus(): array
    {
        return [
            'limit' => 100,
            'remaining' => $this->rateLimitRemaining,
            'reset_seconds' => $this->rateLimitReset,
            'retry_after' => $this->retryAfter,
        ];
    }

    private function parseRateLimitHeaders(array $headers): void
    {
        if (isset($headers['x-ratelimit-remaining'])) {
            $this->rateLimitRemaining = (int)$headers['x-ratelimit-remaining'];
        }
        if (isset($headers['x-ratelimit-reset'])) {
            $this->rateLimitReset = (int)$headers['x-ratelimit-reset'];
        }
        if (isset($headers['retry-after'])) {
            $this->retryAfter = (int)$headers['retry-after'];
        }
    }
}
