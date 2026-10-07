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

class MangaUpdatesProviderAdapter implements MediaProviderInterface
{
    private const BASE_URL = 'https://api.mangaupdates.com/v1';

    public function __construct(
        private ProviderHttpClient $client
    ) {
    }

    public function getProvider(): MediaSourceProvider
    {
        return MediaSourceProvider::MANGAUPDATES;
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

        $url = self::BASE_URL . '/series/search';
        $payload = [
            'search' => $query,
            'page' => $page,
            'perpage' => $perPage,
        ];
        $cacheKey = 'mangaupdates_search_' . md5($query . '_' . $page . '_' . $perPage);

        $response = $this->client->postJson($this->getProvider()->value, $cacheKey, $type->value, $url, $payload, [], 900);

        $items = [];
        $results = $response['results'] ?? [];
        foreach ($results as $item) {
            $record = $item['record'] ?? null;
            if (is_array($record)) {
                $dto = $this->mapToDTO($record);
                if ($dto !== null) {
                    $items[] = $dto;
                }
            }
        }

        $totalCount = isset($response['total_hits']) ? (int)$response['total_hits'] : null;
        $hasMore = ($page * $perPage) < ($totalCount ?? 0);

        return new ProviderSearchResult($items, $totalCount, $page, $hasMore);
    }

    public function getDetails(string $providerItemId, MediaType $type): ?ProviderEntryDTO
    {
        if ($type !== MediaType::MANGA) {
            return null;
        }

        $url = self::BASE_URL . '/series/' . urlencode($providerItemId);
        $cacheKey = 'mangaupdates_details_' . $providerItemId;

        $response = $this->client->getJson($this->getProvider()->value, $cacheKey, $type->value, $url, [], 86400);

        return is_array($response) ? $this->mapToDTO($response) : null;
    }

    private function mapToDTO(array $record): ?ProviderEntryDTO
    {
        $id = $record['series_id'] ?? null;
        if ($id === null) {
            return null;
        }

        $title = (string)($record['title'] ?? '');
        $format = $this->mapFormat((string)($record['type'] ?? ''));
        $status = $this->mapStatus((string)($record['status'] ?? ''));
        $year = isset($record['year']) && is_numeric($record['year']) ? (int)$record['year'] : null;

        $cover = $record['image']['url']['original']
            ?? $record['image']['url']['thumb']
            ?? null;

        $score = null;
        if (isset($record['bayesian_rating']) && (float)$record['bayesian_rating'] > 0) {
            $score = round((float)$record['bayesian_rating'], 2);
        }

        $synopsis = isset($record['description']) ? (string)$record['description'] : null;

        $isAdult = false;
        if (!empty($record['genres'])) {
            foreach ($record['genres'] as $g) {
                $genreName = is_array($g) ? ($g['genre'] ?? '') : (string)$g;
                if (in_array(strtolower($genreName), ['hentai', 'adult', 'erotica'], true)) {
                    $isAdult = true;
                    break;
                }
            }
        }

        return new ProviderEntryDTO(
            $this->getProvider(),
            (string)$id,
            MediaType::MANGA,
            $format,
            $status,
            null,
            $year,
            $title,
            null,
            null,
            $synopsis,
            $cover,
            null,
            null,
            null,
            null,
            null,
            $score,
            0,
            $isAdult,
            null,
            null,
            null,
            (string)$id,
            ['url' => $record['url'] ?? null]
        );
    }

    private function mapFormat(string $raw): MediaFormat
    {
        $rawLower = strtolower(trim($raw));
        return match ($rawLower) {
            'manhwa' => MediaFormat::MANHWA,
            'manhua' => MediaFormat::MANHUA,
            'novel' => MediaFormat::LIGHT_NOVEL,
            'doujinshi' => MediaFormat::DOUJINSHI,
            default => MediaFormat::MANGA,
        };
    }

    private function mapStatus(string $raw): MediaStatus
    {
        $rawLower = strtolower(trim($raw));
        if (str_contains($rawLower, 'complete')) {
            return MediaStatus::FINISHED;
        }
        if (str_contains($rawLower, 'ongoing')) {
            return MediaStatus::RELEASING;
        }
        if (str_contains($rawLower, 'hiatus')) {
            return MediaStatus::HIATUS;
        }
        if (str_contains($rawLower, 'cancelled')) {
            return MediaStatus::CANCELLED;
        }
        return MediaStatus::FINISHED;
    }
}
