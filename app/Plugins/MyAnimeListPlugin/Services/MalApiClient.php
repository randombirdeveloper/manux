<?php

declare(strict_types=1);

namespace App\Plugins\MyAnimeListPlugin\Services;

use App\Application\Contracts\HttpClientInterface;
use App\Modules\Experience\Domain\Repository\MalProfileRepositoryInterface;
use App\Plugins\Contracts\ExternalListProviderInterface;
use App\Plugins\MyAnimeListPlugin\Entities\MalProfile;
use App\Settings\SettingsSchemaManager;
use Psr\Log\LoggerInterface;

final class MalApiClient implements ExternalListProviderInterface
{
    private ?MalProfileRepositoryInterface $profiles;
    private ?HttpClientInterface $httpClient;
    private SettingsSchemaManager $settings;
    private ?LoggerInterface $logger;
    private ?int $rateLimitLimit = null;
    private ?int $rateLimitRemaining = null;
    private ?int $rateLimitReset = null;
    private ?int $retryAfter = null;

    public function __construct(
        ?MalProfileRepositoryInterface $profiles = null,
        ?HttpClientInterface $httpClient = null,
        ?SettingsSchemaManager $settings = null,
        ?LoggerInterface $logger = null
    ) {
        $this->profiles = $profiles ?? (function_exists('app') && app()->has(MalProfileRepositoryInterface::class) ? app(MalProfileRepositoryInterface::class) : null);
        $this->httpClient = $httpClient ?? (function_exists('app') && app()->has(HttpClientInterface::class) ? app(HttpClientInterface::class) : null);
        $this->settings = $settings ?? (function_exists('app') && app()->has(SettingsSchemaManager::class) ? app(SettingsSchemaManager::class) : new SettingsSchemaManager());
        $this->logger = $logger ?? (function_exists('app') && app()->has(LoggerInterface::class) ? app(LoggerInterface::class) : null);
    }

    public function getProviderKey(): string
    {
        return 'myanimelist';
    }

    public function getProviderName(): string
    {
        return 'MyAnimeList';
    }

    public function getProfile(int $userId): ?MalProfile
    {
        return $this->profiles?->findByUserId($userId);
    }

    public function linkAccount(int $userId, string $malUsername): ?MalProfile
    {
        if ($this->profiles === null) {
            return null;
        }

        $profile = $this->getProfile($userId) ?? new MalProfile();
        $profile->user_id = $userId;
        $profile->mal_username = trim($malUsername);

        $fetchResult = $this->fetchMalUserData($malUsername);
        if (!$fetchResult['success']) {
            if ($profile->id !== null) {
                return $profile;
            }
            $profile->anime_count = 0;
            $profile->manga_count = 0;
            $profile->mean_score = 0.0;
            $profile->days_watched = 0.0;
            $profile->stats_json = '{}';
            $this->profiles->save($profile);
            return $profile;
        }

        $stats = $fetchResult['data'];
        $profile->last_synced_at = date('Y-m-d H:i:s');
        $profile->anime_count = (int)($stats['anime_count'] ?? 0);
        $profile->manga_count = (int)($stats['manga_count'] ?? 0);
        $profile->mean_score = (float)($stats['mean_score'] ?? 0.0);
        $profile->days_watched = (float)($stats['days_watched'] ?? 0.0);
        $encoded = json_encode($stats);
        $profile->stats_json = is_string($encoded) ? $encoded : '{}';
        $this->profiles->save($profile);

        return $profile;
    }

    public function syncProfile(int $userId): ?MalProfile
    {
        $profile = $this->getProfile($userId);
        if ($profile === null || $profile->mal_username === '') {
            return null;
        }
        return $this->linkAccount($userId, $profile->mal_username);
    }

    public function search(string $query, string $type = 'anime', int $limit = 10): array
    {
        if ($this->httpClient === null || trim($query) === '') {
            return [];
        }

        $clientId = (string)$this->settings->getSetting('mal_client_id', '');
        $endpoint = strtolower($type) === 'manga' ? 'manga' : 'anime';
        $url = "https://api.myanimelist.net/v2/{$endpoint}?q=" . urlencode($query) . "&limit=" . min($limit, 20);

        try {
            $headers = $clientId !== '' ? ['X-MAL-CLIENT-ID' => $clientId] : [];
            $res = $this->httpClient->request('GET', $url, $headers, '', 8);
            $this->updateRateLimits($res);
            if ($res->isSuccessful()) {
                $json = json_decode($res->body, true);
                if (is_array($json) && isset($json['data'])) {
                    return (array)$json['data'];
                }
            }
        } catch (\Throwable $e) {
            $this->logger?->warning((string)__('errors.search_lookup_failed'), [
                'action' => 'mal_api.search_failed',
                'error' => $e->getMessage(),
                'query' => $query,
            ]);
        }

        return [];
    }

    public function importUserList(string $remoteUsernameOrToken, array $options = []): array
    {
        $res = $this->fetchMalUserData($remoteUsernameOrToken);
        if (!$res['success']) {
            return [];
        }

        $type = strtolower((string)($options['type'] ?? 'anime'));
        return (array)($res['data'][$type === 'manga' ? 'recent_manga' : 'recent_anime'] ?? []);
    }

    public function getRateLimitStatus(): array
    {
        return [
            'limit' => $this->rateLimitLimit ?? 60,
            'remaining' => $this->rateLimitRemaining ?? 60,
            'reset_seconds' => $this->rateLimitReset ?? 60,
            'retry_after' => $this->retryAfter,
        ];
    }

    public function fetchMalUserData(string $username): array
    {
        $clientId = (string)$this->settings->getSetting('mal_client_id', '');
        if ($this->httpClient === null || trim($username) === '') {
            return ['success' => false, 'error' => (string)__('errors.validation_failed'), 'data' => []];
        }

        try {
            $headers = $clientId !== '' ? ['X-MAL-CLIENT-ID' => $clientId] : [];
            $animeList = $this->fetchPaginatedList($username, 'animelist', $headers, 500);
            $mangaList = $this->fetchPaginatedList($username, 'mangalist', $headers, 500);

            $animeStats = $this->calculateListStats($animeList);
            $mangaStats = $this->calculateListStats($mangaList);

            $totalScore = $animeStats['total_score'] + $mangaStats['total_score'];
            $scoredCount = $animeStats['scored_count'] + $mangaStats['scored_count'];
            $meanScore = $scoredCount > 0 ? round($totalScore / $scoredCount, 2) : 0.0;
            $daysWatched = round(($animeStats['episodes_watched'] * 24.0) / 1440.0, 2);

            return [
                'success' => true,
                'data' => [
                    'anime_count' => count($animeList),
                    'manga_count' => count($mangaList),
                    'mean_score' => $meanScore,
                    'days_watched' => $daysWatched,
                    'recent_anime' => array_slice($animeList, 0, 50),
                    'recent_manga' => array_slice($mangaList, 0, 50),
                ],
            ];
        } catch (\Throwable $e) {
            $this->logger?->error((string)__('errors.internal_error'), [
                'action' => 'mal_api.fetch_user_data_failed',
                'error' => $e->getMessage(),
                'username' => $username,
            ]);
            return ['success' => false, 'error' => $e->getMessage(), 'data' => []];
        }
    }

    private function calculateListStats(array $items): array
    {
        $totalScore = 0.0;
        $scoredCount = 0;
        $episodesWatched = 0;
        foreach ($items as $item) {
            $listStatus = (array)($item['list_status'] ?? []);
            $score = (float)($listStatus['score'] ?? 0);
            if ($score > 0) {
                $totalScore += $score;
                $scoredCount++;
            }
            $episodesWatched += (int)($listStatus['num_episodes_watched'] ?? 0);
        }
        return [
            'total_score' => $totalScore,
            'scored_count' => $scoredCount,
            'episodes_watched' => $episodesWatched,
        ];
    }

    private function fetchPaginatedList(string $username, string $listType, array $headers, int $maxItems = 500): array
    {
        $results = [];
        $offset = 0;
        $limit = 100;

        while ($offset < $maxItems) {
            $url = "https://api.myanimelist.net/v2/users/" . urlencode($username) . "/{$listType}?limit={$limit}&offset={$offset}&fields=list_status,num_episodes,num_chapters,num_volumes";
            $res = $this->httpClient->request('GET', $url, $headers, '', 8);
            $this->updateRateLimits($res);
            if (!$res->isSuccessful()) {
                break;
            }
            $json = json_decode($res->body, true);
            if (!is_array($json) || !isset($json['data']) || !is_array($json['data']) || empty($json['data'])) {
                break;
            }
            foreach ($json['data'] as $entry) {
                $results[] = $entry;
            }
            if (count($json['data']) < $limit || !isset($json['paging']['next'])) {
                break;
            }
            $offset += $limit;
        }

        return $results;
    }

    private function updateRateLimits(mixed $response): void
    {
        if (is_object($response) && method_exists($response, 'getHeader')) {
            $limit = $response->getHeader('x-ratelimit-limit');
            if ($limit !== null && $limit !== '') {
                $this->rateLimitLimit = (int)$limit;
            }
            $remaining = $response->getHeader('x-ratelimit-remaining');
            if ($remaining !== null && $remaining !== '') {
                $this->rateLimitRemaining = (int)$remaining;
            }
            $reset = $response->getHeader('x-ratelimit-reset');
            if ($reset !== null && $reset !== '') {
                $this->rateLimitReset = (int)$reset;
            }
            $retryAfter = $response->getHeader('retry-after');
            if ($retryAfter !== null && $retryAfter !== '') {
                $this->retryAfter = (int)$retryAfter;
            }
        }
    }
}
