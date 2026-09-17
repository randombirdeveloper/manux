<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence;

use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaItem;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaFormat;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaSeason;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaStatus;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaType;

final class MediaItemHydrator
{
    public static function hydrate(array $row): MediaItem
    {
        return new MediaItem(
            (int)$row['id'],
            (string)$row['tenant_id'],
            MediaType::from((string)$row['type']),
            MediaFormat::from((string)$row['format']),
            MediaStatus::from((string)$row['status']),
            !empty($row['season']) ? MediaSeason::from((string)$row['season']) : null,
            isset($row['season_year']) ? (int)$row['season_year'] : null,
            (string)$row['title_romaji'],
            isset($row['title_english']) ? (string)$row['title_english'] : null,
            isset($row['title_native']) ? (string)$row['title_native'] : null,
            isset($row['synopsis']) ? (string)$row['synopsis'] : null,
            isset($row['cover_image']) ? (string)$row['cover_image'] : null,
            isset($row['banner_image']) ? (string)$row['banner_image'] : null,
            isset($row['episodes']) ? (int)$row['episodes'] : null,
            isset($row['chapters']) ? (float)$row['chapters'] : null,
            isset($row['volumes']) ? (int)$row['volumes'] : null,
            isset($row['duration']) ? (int)$row['duration'] : null,
            isset($row['average_score']) ? (float)$row['average_score'] : null,
            (int)($row['popularity'] ?? 0),
            (bool)($row['is_adult'] ?? 0),
            isset($row['mal_id']) ? (int)$row['mal_id'] : null,
            isset($row['kitsu_id']) ? (string)$row['kitsu_id'] : null,
            isset($row['mangadex_id']) ? (string)$row['mangadex_id'] : null,
            isset($row['mangaupdates_id']) ? (string)$row['mangaupdates_id'] : null,
            isset($row['anilist_id']) ? (int)$row['anilist_id'] : null,
            !empty($row['extra_meta']) ? json_decode((string)$row['extra_meta'], true) : null,
            (string)$row['created_at'],
            (string)$row['updated_at']
        );
    }

    public static function toParams(MediaItem $item): array
    {
        return [
            'tenant_id' => $item->getTenantId(),
            'type' => $item->getType()->value,
            'format' => $item->getFormat()->value,
            'status' => $item->getStatus()->value,
            'season' => $item->getSeason()?->value,
            'season_year' => $item->getSeasonYear(),
            'title_romaji' => $item->getTitleRomaji(),
            'title_english' => $item->getTitleEnglish(),
            'title_native' => $item->getTitleNative(),
            'synopsis' => $item->getSynopsis(),
            'cover_image' => $item->getCoverImage(),
            'banner_image' => $item->getBannerImage(),
            'episodes' => $item->getEpisodes(),
            'chapters' => $item->getChapters(),
            'volumes' => $item->getVolumes(),
            'duration' => $item->getDuration(),
            'average_score' => $item->getAverageScore(),
            'popularity' => $item->getPopularity(),
            'is_adult' => $item->isAdult() ? 1 : 0,
            'mal_id' => $item->getMalId(),
            'kitsu_id' => $item->getKitsuId(),
            'mangadex_id' => $item->getMangadexId(),
            'mangaupdates_id' => $item->getMangaupdatesId(),
            'anilist_id' => $item->getAnilistId(),
            'extra_meta' => $item->getExtraMeta() !== null ? json_encode($item->getExtraMeta()) : null,
            'created_at' => $item->getCreatedAt(),
            'updated_at' => $item->getUpdatedAt(),
        ];
    }
}
