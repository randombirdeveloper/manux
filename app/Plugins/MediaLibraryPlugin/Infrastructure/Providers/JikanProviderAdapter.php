<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Infrastructure\Providers;

use App\Plugins\MediaLibraryPlugin\Application\Contracts\MediaProviderInterface;
use App\Plugins\MediaLibraryPlugin\Application\DTOs\ProviderEntryDTO;
use App\Plugins\MediaLibraryPlugin\Application\DTOs\ProviderSearchResult;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaFormat;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaSeason;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaSourceProvider;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaStatus;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaType;
use App\Plugins\MediaLibraryPlugin\Infrastructure\Http\ProviderHttpClient;

class JikanProviderAdapter implements MediaProviderInterface
{
    private const BASE_URL = 'https://api.jikan.moe/v4';

    public function __construct(
        private ProviderHttpClient $client
    ) {
    }

    public function getProvider(): MediaSourceProvider
    {
        return MediaSourceProvider::JIKAN;
    }

    public function isAvailable(): bool
    {
        return true;
    }

    public function search(string $query, MediaType $type, int $page = 1, int $perPage = 25): ProviderSearchResult
    {
        $endpoint = $type === MediaType::ANIME ? 'anime' : 'manga';
        $url = self::BASE_URL . '/' . $endpoint . '?q=' . urlencode($query) . '&page=' . $page . '&limit=' . $perPage;
        $cacheKey = 'search_' . md5($query . '_' . $page . '_' . $perPage);

        $response = $this->client->getJson($this->getProvider()->value, $cacheKey, $type->value, $url, [], 900);

        $items = [];
        $data = $response['data'] ?? [];
        foreach ($data as $row) {
            $dto = $this->mapToDTO($row, $type);
            if ($dto !== null) {
                $items[] = $dto;
            }
        }

        $pagination = $response['pagination'] ?? [];
        $hasMore = (bool)($pagination['has_next_page'] ?? false);
        $totalCount = isset($pagination['items']['total']) ? (int)$pagination['items']['total'] : null;

        return new ProviderSearchResult($items, $totalCount, $page, $hasMore);
    }

    public function getDetails(string $providerItemId, MediaType $type): ?ProviderEntryDTO
    {
        $endpoint = $type === MediaType::ANIME ? 'anime' : 'manga';
        $url = self::BASE_URL . '/' . $endpoint . '/' . urlencode($providerItemId) . '/full';
        $cacheKey = 'details_' . $providerItemId;

        $response = $this->client->getJson($this->getProvider()->value, $cacheKey, $type->value, $url, [], 86400);
        $data = $response['data'] ?? null;

        return is_array($data) ? $this->mapToDTO($data, $type) : null;
    }

    private function mapToDTO(array $row, MediaType $type): ?ProviderEntryDTO
    {
        $id = $row['mal_id'] ?? null;
        if ($id === null) {
            return null;
        }

        $format = $this->mapFormat((string)($row['type'] ?? ''), $type);
        $status = $this->mapStatus((string)($row['status'] ?? ''));
        $season = !empty($row['season']) ? $this->mapSeason((string)$row['season']) : null;
        $seasonYear = isset($row['year']) ? (int)$row['year'] : null;

        $cover = $row['images']['webp']['large_image_url']
            ?? $row['images']['jpg']['large_image_url']
            ?? $row['images']['webp']['image_url']
            ?? $row['images']['jpg']['image_url']
            ?? null;

        $isAdult = false;
        if (isset($row['rating']) && str_contains((string)$row['rating'], 'Rx')) {
            $isAdult = true;
        }

        if ($seasonYear === null && !empty($row['aired']['prop']['from']['year'])) {
            $seasonYear = (int)$row['aired']['prop']['from']['year'];
        }
        if ($seasonYear === null && !empty($row['published']['prop']['from']['year'])) {
            $seasonYear = (int)$row['published']['prop']['from']['year'];
        }

        $country = match ($format) {
            MediaFormat::MANHWA, MediaFormat::WEBTOON => 'KR',
            MediaFormat::MANHUA => 'CN',
            default => 'JP',
        };
        $genres = array_values(array_filter(array_column($row['genres'] ?? [], 'name')));
        $studios = array_values(array_filter(array_column($row['studios'] ?? [], 'name')));
        $malScore = isset($row['score']) ? (float)$row['score'] : null;

        return new ProviderEntryDTO(
            $this->getProvider(),
            (string)$id,
            $type,
            $format,
            $status,
            $season,
            $seasonYear,
            (string)($row['title'] ?? ''),
            isset($row['title_english']) ? (string)$row['title_english'] : null,
            isset($row['title_japanese']) ? (string)$row['title_japanese'] : null,
            isset($row['synopsis']) ? (string)$row['synopsis'] : null,
            $cover,
            null,
            isset($row['episodes']) ? (int)$row['episodes'] : null,
            isset($row['chapters']) ? (float)$row['chapters'] : null,
            isset($row['volumes']) ? (int)$row['volumes'] : null,
            isset($row['duration']) ? $this->parseDuration((string)$row['duration']) : null,
            $malScore,
            (int)($row['popularity'] ?? 0),
            $isAdult,
            (int)$id,
            null,
            null,
            null,
            [
                'source' => 'jikan',
                'jikan_url' => $row['url'] ?? null,
                'mal_url' => $row['url'] ?? ('https://myanimelist.net/' . $type->value . '/' . $id),
                'country_of_origin' => $country,
                'mal_score' => $malScore,
                'release_year' => $seasonYear,
                'genres' => $genres,
                'studios' => $studios,
            ]
        );
    }

    private function mapFormat(string $raw, MediaType $type): MediaFormat
    {
        $rawLower = strtolower(trim($raw));
        return match ($rawLower) {
            'tv' => MediaFormat::TV,
            'movie' => MediaFormat::MOVIE,
            'ova' => MediaFormat::OVA,
            'ona' => MediaFormat::ONA,
            'special' => MediaFormat::SPECIAL,
            'manga' => MediaFormat::MANGA,
            'novel', 'lightnovel', 'light novel' => MediaFormat::LIGHT_NOVEL,
            'one-shot', 'oneshot' => MediaFormat::ONE_SHOT,
            'doujinshi' => MediaFormat::DOUJINSHI,
            'manhwa' => MediaFormat::MANHWA,
            'manhua' => MediaFormat::MANHUA,
            default => $type === MediaType::ANIME ? MediaFormat::TV : MediaFormat::MANGA,
        };
    }

    private function mapStatus(string $raw): MediaStatus
    {
        $rawLower = strtolower(trim($raw));
        return match ($rawLower) {
            'finished airing', 'finished' => MediaStatus::FINISHED,
            'currently airing', 'publishing' => MediaStatus::RELEASING,
            'not yet aired', 'not yet published' => MediaStatus::NOT_YET_RELEASED,
            'cancelled' => MediaStatus::CANCELLED,
            'on hiatus', 'hiatus' => MediaStatus::HIATUS,
            default => MediaStatus::FINISHED,
        };
    }

    private function mapSeason(string $raw): ?MediaSeason
    {
        $rawLower = strtolower(trim($raw));
        return match ($rawLower) {
            'winter' => MediaSeason::WINTER,
            'spring' => MediaSeason::SPRING,
            'summer' => MediaSeason::SUMMER,
            'fall' => MediaSeason::FALL,
            default => null,
        };
    }

    private function parseDuration(string $raw): ?int
    {
        if (preg_match('/(\d+)\s*min/i', $raw, $matches)) {
            return (int)$matches[1];
        }
        if (preg_match('/(\d+)\s*hr/i', $raw, $matches)) {
            return (int)$matches[1] * 60;
        }
        return null;
    }
}
