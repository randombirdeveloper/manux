<?php

declare(strict_types=1);

namespace App\Plugins\AniListPlugin\Services;

use App\Application\Contracts\HttpClientInterface;
use App\Infrastructure\Http\CurlHttpClient;
use App\Infrastructure\Services\ServiceEndpointResolver;
use App\Plugins\Contracts\ExternalListProviderInterface;

final class AniListApiClient implements ExternalListProviderInterface
{
    private ?HttpClientInterface $httpClient;
    private int $rateLimitRemaining = 90;
    private int $rateLimitReset = 60;
    private ?int $retryAfter = null;

    public function __construct(?HttpClientInterface $httpClient = null)
    {
        $this->httpClient = $httpClient ?? (function_exists('app') && app()->has(HttpClientInterface::class)
            ? app(HttpClientInterface::class)
            : new CurlHttpClient());
    }

    public function getProviderKey(): string
    {
        return 'anilist';
    }

    public function getProviderName(): string
    {
        return (string)__('plugins.anilist.provider_name');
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
            $graphqlUrl = ServiceEndpointResolver::getDefaultInstance()->resolve('anilist.graphql');
            $response = $this->httpClient->request('POST', $graphqlUrl, [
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
                            siteUrl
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
            $graphqlUrl = ServiceEndpointResolver::getDefaultInstance()->resolve('anilist.graphql');
            $response = $this->httpClient->request('POST', $graphqlUrl, [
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

    public function fetchUserProfileAndLists(string $username, int $maxEntries = 24): array
    {
        $cleanUsername = trim($username);
        if ($this->httpClient === null || $cleanUsername === '') {
            return ['success' => false, 'error' => (string)__('plugins.anilist.invalid_username'), 'data' => []];
        }

        $animeEntriesRaw = $this->importUserList($cleanUsername, ['type' => 'ANIME']);
        $mangaEntriesRaw = $this->importUserList($cleanUsername, ['type' => 'MANGA']);

        $animeList = $this->normalizeEntries($animeEntriesRaw, 'anime', $maxEntries);
        $mangaList = $this->normalizeEntries($mangaEntriesRaw, 'manga', $maxEntries);

        $scoredSum = 0.0;
        $scoredCount = 0;
        $episodesWatched = 0;

        foreach ($animeEntriesRaw as $entry) {
            $score = (float)($entry['score'] ?? 0);
            if ($score > 10.0) {
                $score = round($score / 10.0, 2);
            }
            if ($score > 0.0) {
                $scoredSum += $score;
                $scoredCount++;
            }
            $episodesWatched += (int)($entry['progress'] ?? 0);
        }

        foreach ($mangaEntriesRaw as $entry) {
            $score = (float)($entry['score'] ?? 0);
            if ($score > 10.0) {
                $score = round($score / 10.0, 2);
            }
            if ($score > 0.0) {
                $scoredSum += $score;
                $scoredCount++;
            }
        }

        $meanScore = $scoredCount > 0 ? round($scoredSum / $scoredCount, 2) : 0.0;
        $daysWatched = round(($episodesWatched * 24.0) / 1440.0, 1);
        $profileUrl = ServiceEndpointResolver::getDefaultInstance()->resolve('anilist.profile_url', null, ['username' => $cleanUsername]);

        return [
            'success' => true,
            'data' => [
                'provider' => 'anilist',
                'username' => $cleanUsername,
                'profile_url' => $profileUrl,
                'anime_count' => count($animeEntriesRaw),
                'manga_count' => count($mangaEntriesRaw),
                'mean_score' => $meanScore,
                'days_watched' => $daysWatched,
                'anime_list' => $animeList,
                'manga_list' => $mangaList,
                'synced_at' => date('Y-m-d H:i:s'),
            ],
        ];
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

    private function normalizeEntries(array $entries, string $type, int $maxEntries): array
    {
        $resolver = ServiceEndpointResolver::getDefaultInstance();
        $webUrl = $resolver->resolve('anilist.web_url');
        $normalized = [];
        foreach (array_slice($entries, 0, max(1, $maxEntries)) as $entry) {
            $media = (array)($entry['media'] ?? []);
            $mediaId = (int)($media['id'] ?? ($entry['id'] ?? 0));
            $titles = (array)($media['title'] ?? []);
            $title = (string)($titles['english'] ?: ($titles['romaji'] ?: ($titles['native'] ?: __('plugins.anilist.untitled'))));
            $covers = (array)($media['coverImage'] ?? []);
            $cover = (string)($covers['large'] ?? ($covers['medium'] ?? ''));
            $rawStatus = strtoupper((string)($entry['status'] ?? 'CURRENT'));
            $status = match ($rawStatus) {
                'CURRENT', 'REPEATING' => $type === 'manga' ? 'reading' : 'watching',
                'COMPLETED' => 'completed',
                'PAUSED' => 'on_hold',
                'DROPPED' => 'dropped',
                default => 'planned',
            };
            $score = (float)($entry['score'] ?? 0);
            if ($score > 10.0) {
                $score = round($score / 10.0, 1);
            }
            $total = (int)($type === 'manga' ? ($media['chapters'] ?? 0) : ($media['episodes'] ?? 0));
            $url = (string)($media['siteUrl'] ?? ($mediaId > 0 ? $resolver->resolve('anilist.media_url', null, ['type' => $type, 'id' => $mediaId]) : $webUrl));

            $normalized[] = [
                'external_id' => (string)$mediaId,
                'title' => $title,
                'cover_image' => $cover,
                'status' => $status,
                'score' => $score,
                'progress' => (int)($entry['progress'] ?? 0),
                'total' => $total,
                'type' => $type,
                'url' => $url,
            ];
        }
        return $normalized;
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
