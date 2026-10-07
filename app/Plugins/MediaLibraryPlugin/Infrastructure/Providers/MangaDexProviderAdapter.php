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

class MangaDexProviderAdapter implements MediaProviderInterface
{
    private const BASE_URL = 'https://api.mangadex.org';

    public function __construct(
        private ProviderHttpClient $client
    ) {
    }

    public function getProvider(): MediaSourceProvider
    {
        return MediaSourceProvider::MANGADEX;
    }

    public function isAvailable(): bool
    {
        return true;
    }

    public function search(string $query, MediaType $type, int $page = 1, int $perPage = 25): ProviderSearchResult
    {
        if ($type !== MediaType::MANGA) {
            return new ProviderSearchResult([], 0, $page, false);
        }

        $offset = max(0, ($page - 1) * $perPage);
        $url = self::BASE_URL . '/manga?title=' . urlencode($query) . '&limit=' . $perPage . '&offset=' . $offset . '&includes[]=cover_art';
        $cacheKey = 'mangadex_search_' . md5($query . '_' . $page . '_' . $perPage);

        $response = $this->client->getJson($this->getProvider()->value, $cacheKey, $type->value, $url, [], 900);

        $items = [];
        $data = $response['data'] ?? [];
        foreach ($data as $row) {
            $dto = $this->mapToDTO($row);
            if ($dto !== null) {
                $items[] = $dto;
            }
        }

        $totalCount = isset($response['total']) ? (int)$response['total'] : null;
        $hasMore = ($offset + $perPage) < ($totalCount ?? 0);

        return new ProviderSearchResult($items, $totalCount, $page, $hasMore);
    }

    public function getDetails(string $providerItemId, MediaType $type): ?ProviderEntryDTO
    {
        if ($type !== MediaType::MANGA) {
            return null;
        }

        $url = self::BASE_URL . '/manga/' . urlencode($providerItemId) . '?includes[]=cover_art&includes[]=author';
        $cacheKey = 'mangadex_details_' . $providerItemId;

        $response = $this->client->getJson($this->getProvider()->value, $cacheKey, $type->value, $url, [], 86400);
        $data = $response['data'] ?? null;

        return is_array($data) ? $this->mapToDTO($data) : null;
    }

    private function mapToDTO(array $row): ?ProviderEntryDTO
    {
        $id = $row['id'] ?? null;
        $attrs = $row['attributes'] ?? null;
        if ($id === null || !is_array($attrs)) {
            return null;
        }

        $titleRomaji = $attrs['title']['en']
            ?? $attrs['title']['ja-ro']
            ?? reset($attrs['title'])
            ?? '';

        $titleEnglish = $attrs['altTitles'][0]['en'] ?? ($attrs['title']['en'] ?? null);
        $titleNative = $attrs['title']['ja'] ?? null;

        $synopsis = $attrs['description']['en'] ?? (reset($attrs['description']) ?: null);

        $coverFileName = null;
        $relationships = $row['relationships'] ?? [];
        foreach ($relationships as $rel) {
            if (($rel['type'] ?? '') === 'cover_art' && isset($rel['attributes']['fileName'])) {
                $coverFileName = (string)$rel['attributes']['fileName'];
                break;
            }
        }

        $cover = $coverFileName !== null
            ? 'https://uploads.mangadex.org/covers/' . $id . '/' . $coverFileName . '.512.jpg'
            : null;

        $status = $this->mapStatus((string)($attrs['status'] ?? ''));
        $seasonYear = isset($attrs['year']) ? (int)$attrs['year'] : null;
        $isAdult = in_array((string)($attrs['contentRating'] ?? ''), ['erotica', 'pornographic'], true);

        return new ProviderEntryDTO(
            $this->getProvider(),
            (string)$id,
            MediaType::MANGA,
            MediaFormat::MANGA,
            $status,
            null,
            $seasonYear,
            (string)$titleRomaji,
            $titleEnglish,
            $titleNative,
            $synopsis,
            $cover,
            null,
            null,
            null,
            null,
            null,
            null,
            0,
            $isAdult,
            null,
            null,
            (string)$id,
            null,
            ['content_rating' => $attrs['contentRating'] ?? null]
        );
    }

    private function mapStatus(string $raw): MediaStatus
    {
        $rawLower = strtolower(trim($raw));
        return match ($rawLower) {
            'completed' => MediaStatus::FINISHED,
            'ongoing' => MediaStatus::RELEASING,
            'hiatus' => MediaStatus::HIATUS,
            'cancelled' => MediaStatus::CANCELLED,
            default => MediaStatus::FINISHED,
        };
    }
}
