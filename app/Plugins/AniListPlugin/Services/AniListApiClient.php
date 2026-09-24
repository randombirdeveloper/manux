<?php

declare(strict_types=1);

namespace App\Plugins\AniListPlugin\Services;

use App\Application\Contracts\HttpClientInterface;
use App\Plugins\Contracts\ExternalListProviderInterface;

final class AniListApiClient implements ExternalListProviderInterface
{
    private const GRAPHQL_URL = 'https://graphql.anilist.co';

    private int $rateLimitRemaining = 90;
    private int $rateLimitReset = 60;
    private ?int $retryAfter = null;

    public function __construct(
        private readonly ?HttpClientInterface $httpClient = null
    ) {
    }

    public function getProviderKey(): string
    {
        return 'anilist';
    }

    public function getProviderName(): string
    {
        return 'AniList';
    }

    public function search(string $query, string $type = 'anime', int $limit = 10): array
    {
        if ($this->httpClient === null || trim($query) === '') {
            return [];
        }

        $graphqlQuery = 'query ($search: String, $type: MediaType, $perPage: Int) {
            Page(perPage: $perPage) {
                media(search: $search, type: $type) {
                    id
                    title { romaji english native }
                    format
                    status
                    episodes
                    chapters
                    volumes
                    coverImage { medium large extraLarge }
                    bannerImage
                    averageScore
                    seasonYear
                    season
                    description(asHtml: false)
                }
            }
        }';

        $payload = json_encode([
            'query' => $graphqlQuery,
            'variables' => [
                'search' => $query,
                'type' => strtoupper($type) === 'MANGA' ? 'MANGA' : 'ANIME',
                'perPage' => min($limit, 25),
            ],
        ]);

        try {
            $response = $this->httpClient->request('POST', self::GRAPHQL_URL, [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ], (string)$payload, 8);

            $this->parseRateLimitHeaders($response->headers);

            if ($response->isSuccessful()) {
                $data = json_decode($response->body, true);
                return (array)($data['data']['Page']['media'] ?? []);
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

        $type = strtoupper((string)($options['type'] ?? 'ANIME'));
        $graphqlQuery = 'query ($userName: String, $type: MediaType) {
            MediaListCollection(userName: $userName, type: $type) {
                lists {
                    name
                    isCustomList
                    status
                    entries {
                        id
                        status
                        score(format: POINT_10_DECIMAL)
                        progress
                        progressVolumes
                        repeat
                        notes
                        startedAt { year month day }
                        completedAt { year month day }
                        media {
                            id
                            idMal
                            title { romaji english native }
                            format
                            status
                            episodes
                            chapters
                            volumes
                            coverImage { medium large extraLarge }
                            bannerImage
                            averageScore
                        }
                    }
                }
            }
        }';

        $payload = json_encode([
            'query' => $graphqlQuery,
            'variables' => [
                'userName' => trim($remoteUsernameOrToken),
                'type' => $type === 'MANGA' ? 'MANGA' : 'ANIME',
            ],
        ]);

        try {
            $response = $this->httpClient->request('POST', self::GRAPHQL_URL, [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ], (string)$payload, 10);

            $this->parseRateLimitHeaders($response->headers);

            if ($response->isSuccessful()) {
                $data = json_decode($response->body, true);
                $lists = (array)($data['data']['MediaListCollection']['lists'] ?? []);
                $allEntries = [];
                foreach ($lists as $list) {
                    $entries = (array)($list['entries'] ?? []);
                    foreach ($entries as $entry) {
                        $allEntries[] = $entry;
                    }
                }
                return $allEntries;
            }
        } catch (\Throwable $e) {
            error_log($e->getMessage());
        }

        return [];
    }

    public function getRateLimitStatus(): array
    {
        return [
            'limit' => 90,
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
