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
use App\Settings\SettingsSchemaManager;

class MalProviderAdapter implements MediaProviderInterface
{
    private const BASE_URL = 'https://api.myanimelist.net/v2';

    public function __construct(
        private ProviderHttpClient $client,
        private ?string $clientId = null
    ) {
        if ($this->clientId === null && function_exists('app')) {
            try {
                $settings = app()->has(SettingsSchemaManager::class)
                    ? app(SettingsSchemaManager::class)
                    : new SettingsSchemaManager();
                $this->clientId = (string)$settings->getSetting('media_mal_client_id', '');
            } catch (\Throwable) {
                $this->clientId = null;
            }
        }
    }

    public function getProvider(): MediaSourceProvider
    {
        return MediaSourceProvider::MAL;
    }

    public function isAvailable(): bool
    {
        return !empty($this->clientId);
    }

    public function search(string $query, MediaType $type, int $page = 1, int $perPage = 25): ProviderSearchResult
    {
        if (!$this->isAvailable()) {
            return new ProviderSearchResult([], 0, $page, false);
        }

        $endpoint = $type === MediaType::ANIME ? 'anime' : 'manga';
        $offset = max(0, ($page - 1) * $perPage);
        $fields = 'id,title,main_picture,alternative_titles,synopsis,mean,rank,popularity,num_episodes,status,media_type,num_chapters,num_volumes,start_season';
        $url = self::BASE_URL . '/' . $endpoint . '?q=' . urlencode($query) . '&limit=' . $perPage . '&offset=' . $offset . '&fields=' . $fields;
        $cacheKey = 'mal_search_' . md5($query . '_' . $page . '_' . $perPage);

        $headers = ['X-MAL-CLIENT-ID' => (string)$this->clientId];
        $response = $this->client->getJson($this->getProvider()->value, $cacheKey, $type->value, $url, $headers, 900);

        $items = [];
        $data = $response['data'] ?? [];
        foreach ($data as $wrapper) {
            $node = $wrapper['node'] ?? null;
            if (is_array($node)) {
                $dto = $this->mapToDTO($node, $type);
                if ($dto !== null) {
                    $items[] = $dto;
                }
            }
        }

        $hasMore = !empty($response['paging']['next']);

        return new ProviderSearchResult($items, null, $page, $hasMore);
    }

    public function getDetails(string $providerItemId, MediaType $type): ?ProviderEntryDTO
    {
        if (!$this->isAvailable()) {
            return null;
        }

        $endpoint = $type === MediaType::ANIME ? 'anime' : 'manga';
        $fields = 'id,title,main_picture,alternative_titles,synopsis,mean,rank,popularity,num_episodes,status,media_type,num_chapters,num_volumes,start_season';
        $url = self::BASE_URL . '/' . $endpoint . '/' . urlencode($providerItemId) . '?fields=' . $fields;
        $cacheKey = 'mal_details_' . $providerItemId;

        $headers = ['X-MAL-CLIENT-ID' => (string)$this->clientId];
        $response = $this->client->getJson($this->getProvider()->value, $cacheKey, $type->value, $url, $headers, 86400);

        return is_array($response) ? $this->mapToDTO($response, $type) : null;
    }

    private function mapToDTO(array $row, MediaType $type): ?ProviderEntryDTO
    {
        $id = $row['id'] ?? null;
        if ($id === null) {
            return null;
        }

        $format = $this->mapFormat((string)($row['media_type'] ?? ''), $type);
        $status = $this->mapStatus((string)($row['status'] ?? ''));

        $season = null;
        $seasonYear = null;
        if (!empty($row['start_season']['season'])) {
            $season = $this->mapSeason((string)$row['start_season']['season']);
            $seasonYear = isset($row['start_season']['year']) ? (int)$row['start_season']['year'] : null;
        }

        $cover = $row['main_picture']['large'] ?? $row['main_picture']['medium'] ?? null;

        return new ProviderEntryDTO(
            $this->getProvider(),
            (string)$id,
            $type,
            $format,
            $status,
            $season,
            $seasonYear,
            (string)($row['title'] ?? ''),
            isset($row['alternative_titles']['en']) ? (string)$row['alternative_titles']['en'] : null,
            isset($row['alternative_titles']['ja']) ? (string)$row['alternative_titles']['ja'] : null,
            isset($row['synopsis']) ? (string)$row['synopsis'] : null,
            $cover,
            null,
            isset($row['num_episodes']) && $row['num_episodes'] > 0 ? (int)$row['num_episodes'] : null,
            isset($row['num_chapters']) && $row['num_chapters'] > 0 ? (float)$row['num_chapters'] : null,
            isset($row['num_volumes']) && $row['num_volumes'] > 0 ? (int)$row['num_volumes'] : null,
            null,
            isset($row['mean']) ? (float)$row['mean'] : null,
            (int)($row['popularity'] ?? 0),
            false,
            (int)$id,
            null,
            null,
            null,
            null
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
            'novel', 'light_novel' => MediaFormat::LIGHT_NOVEL,
            'one_shot' => MediaFormat::ONE_SHOT,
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
            'finished_airing', 'finished' => MediaStatus::FINISHED,
            'currently_airing', 'currently_publishing' => MediaStatus::RELEASING,
            'not_yet_aired', 'not_yet_published' => MediaStatus::NOT_YET_RELEASED,
            'on_hiatus' => MediaStatus::HIATUS,
            'discontinued' => MediaStatus::CANCELLED,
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
}
