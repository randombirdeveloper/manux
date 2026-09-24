<?php

declare(strict_types=1);

namespace App\Plugins\EpisodeDiscussionPlugin\ReleaseSources;

use App\Application\Contracts\HttpClientInterface;
use App\Plugins\Contracts\ReleaseSourceInterface;
use Psr\Log\LoggerInterface;

final class AniListAiringSource implements ReleaseSourceInterface
{
    private const GRAPHQL_URL = 'https://graphql.anilist.co';

    public function __construct(
        private readonly ?HttpClientInterface $httpClient = null,
        private readonly ?LoggerInterface $logger = null
    ) {
    }

    public function getSourceKey(): string
    {
        return 'anilist_airing';
    }

    public function fetchLatestReleases(array $seriesConfig = []): array
    {
        if ($this->httpClient === null) {
            return [];
        }

        $now = time();
        $after = $now - 86400;
        $before = $now + 86400;

        $graphqlQuery = 'query ($after: Int, $before: Int, $page: Int) {
            Page(page: $page, perPage: 50) {
                airingSchedules(airingAt_greater: $after, airingAt_lesser: $before, sort: TIME) {
                    id
                    airingAt
                    episode
                    media {
                        id
                        idMal
                        title { romaji english native }
                        coverImage { large }
                        siteUrl
                    }
                }
            }
        }';

        $payload = json_encode([
            'query' => $graphqlQuery,
            'variables' => [
                'after' => $after,
                'before' => $before,
                'page' => 1,
            ],
        ]);

        try {
            $response = $this->httpClient->request('POST', self::GRAPHQL_URL, [
                'Content-Type: application/json',
                'Accept: application/json',
            ], (string)$payload, 10);

            if ($response->isSuccessful()) {
                $data = json_decode($response->body, true);
                $schedules = (array)($data['data']['Page']['airingSchedules'] ?? []);
                $releases = [];

                foreach ($schedules as $item) {
                    $media = (array)($item['media'] ?? []);
                    $title = (string)($media['title']['romaji'] ?? ($media['title']['english'] ?? ''));
                    $releases[] = [
                        'source_key' => $this->getSourceKey(),
                        'release_id' => (string)$item['id'],
                        'media_id' => (int)($media['id'] ?? 0),
                        'media_title' => $title,
                        'episode_number' => (float)($item['episode'] ?? 1.0),
                        'airing_at' => (int)($item['airingAt'] ?? $now),
                        'cover_image' => (string)($media['coverImage']['large'] ?? ''),
                        'site_url' => (string)($media['siteUrl'] ?? ''),
                    ];
                }

                return $releases;
            }
        } catch (\Throwable $e) {
            $this->logger?->warning((string)__('errors.internal_error'), [
                'error' => $e->getMessage(),
            ]);
        }

        return [];
    }

    public function fetchAiringSchedule(string $season, int $year): array
    {
        return $this->fetchLatestReleases();
    }
}
