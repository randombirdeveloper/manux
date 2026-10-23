<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Infrastructure\Providers;

use App\Plugins\MediaLibraryPlugin\Application\Contracts\MediaProviderInterface;
use App\Plugins\MediaLibraryPlugin\Application\DTOs\ProviderEntryDTO;
use App\Plugins\MediaLibraryPlugin\Application\DTOs\ProviderSearchResult;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaFormat;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaSourceProvider;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaStatus;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaType;
use App\Plugins\MediaLibraryPlugin\Infrastructure\Http\ProviderHttpClient;

class KitsuProviderAdapter implements MediaProviderInterface
{
    private const BASE_URL = 'https://kitsu.app/api/edge';

    public function __construct(
        private ProviderHttpClient $client
    ) {
    }

    public function getProvider(): MediaSourceProvider
    {
        return MediaSourceProvider::KITSU;
    }

    public function isAvailable(): bool
    {
        return true;
    }

    public function search(string $query, MediaType $type, int $page = 1, int $perPage = 25): ProviderSearchResult
    {
        $endpoint = $type === MediaType::ANIME ? 'anime' : 'manga';
        $offset = max(0, ($page - 1) * $perPage);
        $url = self::BASE_URL . '/' . $endpoint . '?filter[text]=' . urlencode($query) . '&page[limit]=' . $perPage . '&page[offset]=' . $offset;
        $cacheKey = 'kitsu_search_' . md5($query . '_' . $page . '_' . $perPage);

        $headers = ['Accept' => 'application/vnd.api+json'];
        $response = $this->client->getJson($this->getProvider()->value, $cacheKey, $type->value, $url, $headers, 900);

        $items = [];
        $data = $response['data'] ?? [];
        foreach ($data as $row) {
            $dto = $this->mapToDTO($row, $type);
            if ($dto !== null) {
                $items[] = $dto;
            }
        }

        $meta = $response['meta'] ?? [];
        $totalCount = isset($meta['count']) ? (int)$meta['count'] : null;
        $hasMore = !empty($response['links']['next']);

        return new ProviderSearchResult($items, $totalCount, $page, $hasMore);
    }

    public function getDetails(string $providerItemId, MediaType $type): ?ProviderEntryDTO
    {
        $endpoint = $type === MediaType::ANIME ? 'anime' : 'manga';
        $url = self::BASE_URL . '/' . $endpoint . '/' . urlencode($providerItemId);
        $cacheKey = 'kitsu_details_' . $providerItemId;

        $headers = ['Accept' => 'application/vnd.api+json'];
        $response = $this->client->getJson($this->getProvider()->value, $cacheKey, $type->value, $url, $headers, 86400);
        $data = $response['data'] ?? null;

        return is_array($data) ? $this->mapToDTO($data, $type) : null;
    }

    private function mapToDTO(array $row, MediaType $type): ?ProviderEntryDTO
    {
        $id = $row['id'] ?? null;
        $attrs = $row['attributes'] ?? null;
        if ($id === null || !is_array($attrs)) {
            return null;
        }

        $format = $this->mapFormat((string)($attrs['subtype'] ?? ''), $type);
        $status = $this->mapStatus((string)($attrs['status'] ?? ''));

        $seasonYear = null;
        if (!empty($attrs['startDate'])) {
            $seasonYear = (int)substr((string)$attrs['startDate'], 0, 4);
        }

        $cover = $attrs['posterImage']['large']
            ?? $attrs['posterImage']['original']
            ?? $attrs['posterImage']['medium']
            ?? null;

        $banner = $attrs['coverImage']['large']
            ?? $attrs['coverImage']['original']
            ?? null;

        $titleRomaji = $attrs['titles']['en_jp']
            ?? $attrs['canonicalTitle']
            ?? $attrs['titles']['en']
            ?? '';

        $score = null;
        if (isset($attrs['averageRating']) && (float)$attrs['averageRating'] > 0) {
            $score = round((float)$attrs['averageRating'] / 10.0, 2);
        }

        $country = match ($format) {
            MediaFormat::MANHWA, MediaFormat::WEBTOON => 'KR',
            MediaFormat::MANHUA => 'CN',
            default => 'JP',
        };
        $slug = $attrs['slug'] ?? null;

        return new ProviderEntryDTO(
            $this->getProvider(),
            (string)$id,
            $type,
            $format,
            $status,
            null,
            $seasonYear,
            (string)$titleRomaji,
            isset($attrs['titles']['en']) ? (string)$attrs['titles']['en'] : null,
            isset($attrs['titles']['ja_jp']) ? (string)$attrs['titles']['ja_jp'] : null,
            isset($attrs['synopsis']) ? (string)$attrs['synopsis'] : null,
            $cover,
            $banner,
            isset($attrs['episodeCount']) ? (int)$attrs['episodeCount'] : null,
            isset($attrs['chapterCount']) ? (float)$attrs['chapterCount'] : null,
            isset($attrs['volumeCount']) ? (int)$attrs['volumeCount'] : null,
            isset($attrs['episodeLength']) ? (int)$attrs['episodeLength'] : null,
            $score,
            (int)($attrs['userCount'] ?? 0),
            (bool)($attrs['nsfw'] ?? false),
            null,
            (string)$id,
            null,
            null,
            [
                'source' => 'kitsu',
                'kitsu_slug' => $slug,
                'kitsu_url' => 'https://kitsu.app/' . $type->value . '/' . ($slug ?: $id),
                'country_of_origin' => $country,
                'kitsu_score' => isset($attrs['averageRating']) ? round((float)$attrs['averageRating'], 2) : null,
                'mal_score' => $score,
                'release_year' => $seasonYear,
                'start_date' => $attrs['startDate'] ?? null,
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
            'novel' => MediaFormat::LIGHT_NOVEL,
            'oneshot', 'one_shot' => MediaFormat::ONE_SHOT,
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
            'finished' => MediaStatus::FINISHED,
            'current' => MediaStatus::RELEASING,
            'tba', 'unreleased', 'upcoming' => MediaStatus::NOT_YET_RELEASED,
            default => MediaStatus::FINISHED,
        };
    }
}
