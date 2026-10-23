<?php

declare(strict_types=1);

namespace App\Plugins\KitsuPlugin\Services;

use App\Application\Contracts\HttpClientInterface;
use App\Infrastructure\Http\CurlHttpClient;
use App\Infrastructure\Services\ServiceEndpointResolver;
use App\Plugins\Contracts\ExternalListProviderInterface;

final class KitsuApiClient implements ExternalListProviderInterface
{
    private ?HttpClientInterface $httpClient;
    private int $rateLimitRemaining = 100;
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
        return 'kitsu';
    }

    public function getProviderName(): string
    {
        return (string)__('plugins.kitsu.provider_name');
    }

    public function search(string $query, string $type = 'anime', int $limit = 10): array
    {
        if ($this->httpClient === null || trim($query) === '') {
            return [];
        }

        $endpoint = strtolower($type) === 'manga' ? 'manga' : 'anime';
        $baseUrl = ServiceEndpointResolver::getDefaultInstance()->resolve('kitsu.api_v1');
        $url = $baseUrl . '/' . $endpoint . '?filter[text]=' . urlencode($query) . '&page[limit]=' . min($limit, 20);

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
        $fetched = $this->fetchRawLibraryWithIncluded($remoteUsernameOrToken, (int)($options['limit'] ?? 500));
        return $fetched['entries'];
    }

    public function fetchUserProfileAndLists(string $username, int $maxEntries = 24): array
    {
        $cleanUsername = trim($username);
        if ($this->httpClient === null || $cleanUsername === '') {
            return ['success' => false, 'error' => (string)__('plugins.kitsu.invalid_username'), 'data' => []];
        }

        $fetched = $this->fetchRawLibraryWithIncluded($cleanUsername, max(50, $maxEntries * 2));
        $entries = $fetched['entries'];
        $includedMap = $fetched['included'];
        $resolvedUsername = (string)($fetched['username'] ?: $cleanUsername);
        $resolver = ServiceEndpointResolver::getDefaultInstance();
        $webUrl = $resolver->resolve('kitsu.web_url');

        $animeList = [];
        $mangaList = [];
        $animeCount = 0;
        $mangaCount = 0;
        $scoredSum = 0.0;
        $scoredCount = 0;
        $episodesWatched = 0;

        foreach ($entries as $entry) {
            $attrs = (array)($entry['attributes'] ?? []);
            $rels = (array)($entry['relationships'] ?? []);

            $mediaType = 'anime';
            $mediaId = (string)($rels['anime']['data']['id'] ?? ($rels['media']['data']['id'] ?? ''));
            if ($mediaId === '' && isset($rels['manga']['data']['id'])) {
                $mediaType = 'manga';
                $mediaId = (string)$rels['manga']['data']['id'];
            } elseif (isset($rels['media']['data']['type']) && strtolower((string)$rels['media']['data']['type']) === 'manga') {
                $mediaType = 'manga';
            }

            $mediaAttrs = $includedMap["{$mediaType}:{$mediaId}"] ?? ($entry['media'] ?? []);
            $title = (string)($mediaAttrs['canonicalTitle'] ?? ($mediaAttrs['titles']['en'] ?? ($mediaAttrs['titles']['en_jp'] ?? ($attrs['title'] ?? __('plugins.kitsu.item_fallback', ['id' => $mediaId])))));
            $poster = (array)($mediaAttrs['posterImage'] ?? []);
            $cover = (string)($poster['medium'] ?? ($poster['small'] ?? ($poster['original'] ?? '')));
            $slug = (string)($mediaAttrs['slug'] ?? $mediaId);

            $ratingTwenty = (int)($attrs['ratingTwenty'] ?? 0);
            $score = $ratingTwenty > 0 ? round($ratingTwenty / 2.0, 1) : (float)($attrs['rating'] ?? 0.0);
            if ($score > 0.0) {
                $scoredSum += $score;
                $scoredCount++;
            }

            $progress = (int)($attrs['progress'] ?? 0);
            $rawStatus = strtolower((string)($attrs['status'] ?? 'current'));
            $status = match ($rawStatus) {
                'current' => $mediaType === 'manga' ? 'reading' : 'watching',
                'completed' => 'completed',
                'on_hold' => 'on_hold',
                'dropped' => 'dropped',
                default => 'planned',
            };

            $item = [
                'external_id' => $mediaId !== '' ? $mediaId : (string)($entry['id'] ?? ''),
                'title' => $title,
                'cover_image' => $cover,
                'status' => $status,
                'score' => $score,
                'progress' => $progress,
                'total' => (int)($mediaType === 'manga' ? ($mediaAttrs['chapterCount'] ?? 0) : ($mediaAttrs['episodeCount'] ?? 0)),
                'type' => $mediaType,
                'url' => $slug !== '' ? $resolver->resolve('kitsu.media_url', null, ['type' => $mediaType, 'slug' => $slug]) : $webUrl,
            ];

            if ($mediaType === 'manga') {
                $mangaCount++;
                if (count($mangaList) < $maxEntries) {
                    $mangaList[] = $item;
                }
            } else {
                $animeCount++;
                $episodesWatched += $progress;
                if (count($animeList) < $maxEntries) {
                    $animeList[] = $item;
                }
            }
        }

        $meanScore = $scoredCount > 0 ? round($scoredSum / $scoredCount, 2) : 0.0;
        $daysWatched = round(($episodesWatched * 24.0) / 1440.0, 1);

        return [
            'success' => true,
            'data' => [
                'provider' => 'kitsu',
                'username' => $resolvedUsername,
                'profile_url' => $resolver->resolve('kitsu.profile_url', null, ['username' => $resolvedUsername]),
                'anime_count' => $animeCount,
                'manga_count' => $mangaCount,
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
            'limit' => 100,
            'remaining' => $this->rateLimitRemaining,
            'reset_seconds' => $this->rateLimitReset,
            'retry_after' => $this->retryAfter,
        ];
    }

    private function fetchRawLibraryWithIncluded(string $remoteUsernameOrToken, int $maxItems): array
    {
        $empty = ['username' => trim($remoteUsernameOrToken), 'entries' => [], 'included' => []];
        if ($this->httpClient === null || trim($remoteUsernameOrToken) === '') {
            return $empty;
        }

        $cleanName = trim($remoteUsernameOrToken);
        $baseUrl = ServiceEndpointResolver::getDefaultInstance()->resolve('kitsu.api_v1');
        $userUrl = $baseUrl . '/users?filter[name]=' . urlencode($cleanName);

        try {
            $userRes = $this->httpClient->request('GET', $userUrl, ['Accept' => 'application/vnd.api+json'], '', 8);
            $this->parseRateLimitHeaders($userRes->headers);
            if (!$userRes->isSuccessful()) {
                return $empty;
            }

            $userData = json_decode($userRes->body, true);
            $users = (array)($userData['data'] ?? []);
            if (empty($users)) {
                $slugRes = $this->httpClient->request('GET', $baseUrl . '/users?filter[slug]=' . urlencode($cleanName), ['Accept' => 'application/vnd.api+json'], '', 8);
                if ($slugRes->isSuccessful()) {
                    $slugData = json_decode($slugRes->body, true);
                    $users = (array)($slugData['data'] ?? []);
                }
            }
            if (empty($users)) {
                return $empty;
            }

            $kitsuUserId = (string)($users[0]['id'] ?? '');
            $resolvedName = (string)($users[0]['attributes']['name'] ?? ($users[0]['attributes']['slug'] ?? $cleanName));
            if ($kitsuUserId === '') {
                return $empty;
            }

            $allEntries = [];
            $includedMap = [];
            $offset = 0;
            $limit = min(100, max(10, $maxItems));

            while ($offset < $maxItems) {
                $entriesUrl = $baseUrl . '/library-entries?filter[userId]=' . urlencode($kitsuUserId) . '&include=anime,manga&page[limit]=' . $limit . '&page[offset]=' . $offset;
                $entriesRes = $this->httpClient->request('GET', $entriesUrl, ['Accept' => 'application/vnd.api+json'], '', 10);
                $this->parseRateLimitHeaders($entriesRes->headers);

                if (!$entriesRes->isSuccessful()) {
                    break;
                }

                $entriesData = json_decode($entriesRes->body, true);
                $pageEntries = (array)($entriesData['data'] ?? []);
                foreach ((array)($entriesData['included'] ?? []) as $inc) {
                    $incType = strtolower((string)($inc['type'] ?? ''));
                    $incId = (string)($inc['id'] ?? '');
                    if ($incType !== '' && $incId !== '') {
                        $includedMap["{$incType}:{$incId}"] = (array)($inc['attributes'] ?? []);
                    }
                }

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

            return ['username' => $resolvedName, 'entries' => $allEntries, 'included' => $includedMap];
        } catch (\Throwable $e) {
            error_log($e->getMessage());
            return $empty;
        }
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
