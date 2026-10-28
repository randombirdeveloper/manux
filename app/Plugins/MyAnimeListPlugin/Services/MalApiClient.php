<?php

declare(strict_types=1);

namespace App\Plugins\MyAnimeListPlugin\Services;

use App\Application\Contracts\HttpClientInterface;
use App\Infrastructure\Http\CurlHttpClient;
use App\Infrastructure\Services\ServiceEndpointResolver;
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

    public function __construct(?MalProfileRepositoryInterface $profiles = null, ?HttpClientInterface $httpClient = null, ?SettingsSchemaManager $settings = null, ?LoggerInterface $logger = null)
    {
        $c = function_exists('app') ? app() : null;
        $this->profiles = $profiles ?? ($c !== null && $c->has(MalProfileRepositoryInterface::class) ? $c->get(MalProfileRepositoryInterface::class) : null);
        $this->httpClient = $httpClient ?? ($c !== null && $c->has(HttpClientInterface::class) ? $c->get(HttpClientInterface::class) : new CurlHttpClient());
        $this->settings = $settings ?? ($c !== null && $c->has(SettingsSchemaManager::class) ? $c->get(SettingsSchemaManager::class) : new SettingsSchemaManager());
        $this->logger = $logger ?? ($c !== null && $c->has(LoggerInterface::class) ? $c->get(LoggerInterface::class) : null);
    }

    public function getProviderKey(): string
    {
        return 'myanimelist';
    }
    public function getProviderName(): string
    {
        return (string)__('plugins.mal.provider_name');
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
            [$profile->anime_count, $profile->manga_count, $profile->mean_score, $profile->days_watched, $profile->stats_json] = [0, 0, 0.0, 0.0, '{}'];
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
        return ($profile === null || $profile->mal_username === '') ? null : $this->linkAccount($userId, $profile->mal_username);
    }

    public function search(string $query, string $type = 'anime', int $limit = 10): array
    {
        if ($this->httpClient === null || trim($query) === '') {
            return [];
        }
        $clientId = (string)$this->settings->getSetting('mal_client_id', '');
        $endpoint = strtolower($type) === 'manga' ? 'manga' : 'anime';
        $apiBase = ServiceEndpointResolver::getDefaultInstance()->resolve('myanimelist.api_v2');
        $url = "{$apiBase}/{$endpoint}?q=" . urlencode($query) . '&limit=' . min($limit, 20);
        try {
            $res = $this->httpClient->request('GET', $url, $clientId !== '' ? ['X-MAL-CLIENT-ID' => $clientId] : [], '', 8);
            $this->updateRateLimits($res);
            $json = $res->isSuccessful() ? json_decode($res->body, true) : null;
            if (is_array($json) && isset($json['data'])) {
                return (array)$json['data'];
            }
        } catch (\Throwable $e) {
            $this->logger?->warning((string)__('errors.search_lookup_failed'), ['action' => 'mal_api.search_failed', 'error' => $e->getMessage(), 'query' => $query]);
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

    public function fetchUserProfileAndLists(string $username, int $maxEntries = 24): array
    {
        $cleanUsername = trim($username);
        if ($cleanUsername === '') {
            return ['success' => false, 'error' => (string)__('plugins.mal.invalid_username'), 'data' => []];
        }
        $res = $this->fetchMalUserData($cleanUsername);
        if (!$res['success']) {
            return $res;
        }
        $data = (array)$res['data'];
        $animeList = $this->normalizeMalEntries((array)($data['recent_anime'] ?? []), 'anime', $maxEntries);
        $mangaList = $this->normalizeMalEntries((array)($data['recent_manga'] ?? []), 'manga', $maxEntries);
        return [
            'success' => true,
            'data' => [
                'provider' => 'myanimelist', 'username' => $cleanUsername,
                'profile_url' => ServiceEndpointResolver::getDefaultInstance()->resolve('myanimelist.profile_url', null, ['username' => $cleanUsername]),
                'anime_count' => (int)($data['anime_count'] ?? count($animeList)), 'manga_count' => (int)($data['manga_count'] ?? count($mangaList)),
                'mean_score' => (float)($data['mean_score'] ?? 0.0), 'days_watched' => (float)($data['days_watched'] ?? 0.0),
                'anime_list' => $animeList, 'manga_list' => $mangaList, 'synced_at' => date('Y-m-d H:i:s'),
            ],
        ];
    }

    public function getRateLimitStatus(): array
    {
        return ['limit' => $this->rateLimitLimit ?? 60, 'remaining' => $this->rateLimitRemaining ?? 60, 'reset_seconds' => $this->rateLimitReset ?? 60, 'retry_after' => $this->retryAfter];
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
            if (empty($animeList) && empty($mangaList)) {
                $jikanFallback = $this->fetchJikanUserFallback($username);
                if ($jikanFallback !== null) {
                    return ['success' => true, 'data' => $jikanFallback];
                }
            }
            $animeStats = $this->calculateListStats($animeList);
            $mangaStats = $this->calculateListStats($mangaList);
            $totalScore = $animeStats['total_score'] + $mangaStats['total_score'];
            $scoredCount = $animeStats['scored_count'] + $mangaStats['scored_count'];
            return [
                'success' => true,
                'data' => [
                    'anime_count' => count($animeList), 'manga_count' => count($mangaList),
                    'mean_score' => $scoredCount > 0 ? round($totalScore / $scoredCount, 2) : 0.0,
                    'days_watched' => round(($animeStats['episodes_watched'] * 24.0) / 1440.0, 2),
                    'recent_anime' => array_slice($animeList, 0, 50), 'recent_manga' => array_slice($mangaList, 0, 50),
                ],
            ];
        } catch (\Throwable $e) {
            $this->logger?->error((string)__('errors.internal_error'), ['action' => 'mal_api.fetch_user_data_failed', 'error' => $e->getMessage(), 'username' => $username]);
            return ['success' => false, 'error' => $e->getMessage(), 'data' => []];
        }
    }

    private function fetchJikanUserFallback(string $username): ?array
    {
        if ($this->httpClient === null) {
            return null;
        }
        $jikanBase = ServiceEndpointResolver::getDefaultInstance()->resolve('myanimelist.jikan_v4');
        $res = $this->httpClient->request('GET', $jikanBase . '/users/' . urlencode(trim($username)) . '/full', ['Accept' => 'application/json'], '', 8);
        $decoded = $res->isSuccessful() ? json_decode($res->body, true) : null;
        if (!is_array($decoded) || !isset($decoded['data']) || !is_array($decoded['data'])) {
            return null;
        }
        $userData = $decoded['data'];
        $animeStats = (array)($userData['statistics']['anime'] ?? []);
        $mangaStats = (array)($userData['statistics']['manga'] ?? []);
        $recentAnime = $this->mapJikanFavorites((array)($userData['favorites']['anime'] ?? []), 'anime');
        $recentManga = $this->mapJikanFavorites((array)($userData['favorites']['manga'] ?? []), 'manga');
        return [
            'anime_count' => (int)($animeStats['total_entries'] ?? count($recentAnime)),
            'manga_count' => (int)($mangaStats['total_entries'] ?? count($recentManga)),
            'mean_score' => round((float)($animeStats['mean_score'] ?? 0.0), 2),
            'days_watched' => round((float)($animeStats['days_watched'] ?? 0.0), 2),
            'recent_anime' => $recentAnime, 'recent_manga' => $recentManga,
        ];
    }

    private function mapJikanFavorites(array $favorites, string $type): array
    {
        $progressKey = $type === 'manga' ? 'num_chapters_read' : 'num_episodes_watched';
        $fallbackTitle = (string)__($type === 'manga' ? 'plugins.mal.manga' : 'plugins.mal.anime');
        $mapped = [];
        foreach ($favorites as $fav) {
            $mapped[] = [
                'node' => ['id' => (int)($fav['mal_id'] ?? 0), 'title' => (string)($fav['title'] ?? $fallbackTitle), 'main_picture' => ['medium' => (string)($fav['images']['jpg']['image_url'] ?? '')]],
                'list_status' => ['status' => 'completed', 'score' => 0, $progressKey => 0],
            ];
        }
        return $mapped;
    }

    private function normalizeMalEntries(array $items, string $type, int $maxEntries): array
    {
        $resolver = ServiceEndpointResolver::getDefaultInstance();
        $webUrl = $resolver->resolve('myanimelist.web_url');
        $normalized = [];
        foreach (array_slice($items, 0, max(1, $maxEntries)) as $item) {
            $node = (array)($item['node'] ?? $item);
            $statusBlock = (array)($item['list_status'] ?? []);
            $id = (int)($node['id'] ?? ($node['mal_id'] ?? 0));
            $rawStatus = strtolower((string)($statusBlock['status'] ?? 'watching'));
            $normalized[] = [
                'external_id' => (string)$id, 'title' => (string)($node['title'] ?? __('plugins.mal.untitled')),
                'cover_image' => (string)($node['main_picture']['large'] ?? ($node['main_picture']['medium'] ?? ($node['images']['jpg']['image_url'] ?? ''))),
                'status' => match ($rawStatus) {
                    'watching', 'reading' => $type === 'manga' ? 'reading' : 'watching',
                    'completed', 'on_hold', 'dropped' => $rawStatus,
                    default => 'planned',
                },
                'score' => (float)($statusBlock['score'] ?? 0.0),
                'progress' => (int)($type === 'manga' ? ($statusBlock['num_chapters_read'] ?? 0) : ($statusBlock['num_episodes_watched'] ?? 0)),
                'total' => (int)($type === 'manga' ? ($node['num_chapters'] ?? 0) : ($node['num_episodes'] ?? 0)),
                'type' => $type, 'url' => $id > 0 ? $resolver->resolve('myanimelist.media_url', null, ['type' => $type, 'id' => $id]) : $webUrl,
            ];
        }
        return $normalized;
    }

    private function calculateListStats(array $items): array
    {
        [$totalScore, $scoredCount, $episodesWatched] = [0.0, 0, 0];
        foreach ($items as $item) {
            $listStatus = (array)($item['list_status'] ?? []);
            $score = (float)($listStatus['score'] ?? 0);
            if ($score > 0) {
                $totalScore += $score;
                $scoredCount++;
            }
            $episodesWatched += (int)($listStatus['num_episodes_watched'] ?? 0);
        }
        return ['total_score' => $totalScore, 'scored_count' => $scoredCount, 'episodes_watched' => $episodesWatched];
    }

    private function fetchPaginatedList(string $username, string $listType, array $headers, int $maxItems = 500): array
    {
        $apiBase = ServiceEndpointResolver::getDefaultInstance()->resolve('myanimelist.api_v2');
        $results = [];
        for ($offset = 0, $limit = 100; $offset < $maxItems; $offset += $limit) {
            $url = "{$apiBase}/users/" . urlencode($username) . "/{$listType}?limit={$limit}&offset={$offset}&fields=list_status,num_episodes,num_chapters,num_volumes";
            $res = $this->httpClient->request('GET', $url, $headers, '', 8);
            $this->updateRateLimits($res);
            $json = $res->isSuccessful() ? json_decode($res->body, true) : null;
            if (!is_array($json) || empty($json['data']) || !is_array($json['data'])) {
                break;
            }
            array_push($results, ...$json['data']);
            if (count($json['data']) < $limit || !isset($json['paging']['next'])) {
                break;
            }
        }
        return $results;
    }

    private function updateRateLimits(mixed $response): void
    {
        if (!is_object($response) || !method_exists($response, 'getHeader')) {
            return;
        }
        $this->rateLimitLimit = ($l = $response->getHeader('x-ratelimit-limit')) !== null && $l !== '' ? (int)$l : $this->rateLimitLimit;
        $this->rateLimitRemaining = ($r = $response->getHeader('x-ratelimit-remaining')) !== null && $r !== '' ? (int)$r : $this->rateLimitRemaining;
        $this->rateLimitReset = ($s = $response->getHeader('x-ratelimit-reset')) !== null && $s !== '' ? (int)$s : $this->rateLimitReset;
        $this->retryAfter = ($a = $response->getHeader('retry-after')) !== null && $a !== '' ? (int)$a : $this->retryAfter;
    }
}
