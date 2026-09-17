<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence;

use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaEntry;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaItem;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaFormat;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaLibraryStatus;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaSeason;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaStatus;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaType;

final class MediaEntryHydrator
{
    public static function hydrateWithItem(array $row): MediaEntry
    {
        $entry = new MediaEntry(
            (int)$row['id'],
            (string)$row['tenant_id'],
            (int)$row['user_id'],
            (int)$row['media_item_id'],
            MediaLibraryStatus::from((string)$row['status']),
            isset($row['score']) ? (float)$row['score'] : null,
            (int)($row['progress_episodes'] ?? 0),
            (float)($row['progress_chapters'] ?? 0.00),
            (int)($row['progress_volumes'] ?? 0),
            isset($row['start_date']) ? (string)$row['start_date'] : null,
            isset($row['finish_date']) ? (string)$row['finish_date'] : null,
            isset($row['notes']) ? (string)$row['notes'] : null,
            (bool)($row['is_private'] ?? 0),
            (int)($row['rewatch_count'] ?? 0),
            (string)$row['created_at'],
            (string)$row['updated_at']
        );

        if (isset($row['mi_type'])) {
            $item = new MediaItem(
                (int)$row['media_item_id'],
                (string)$row['mi_tenant_id'],
                MediaType::from((string)$row['mi_type']),
                MediaFormat::from((string)$row['mi_format']),
                MediaStatus::from((string)$row['mi_status']),
                !empty($row['mi_season']) ? MediaSeason::from((string)$row['mi_season']) : null,
                isset($row['mi_season_year']) ? (int)$row['mi_season_year'] : null,
                (string)$row['mi_title_romaji'],
                isset($row['mi_title_english']) ? (string)$row['mi_title_english'] : null,
                isset($row['mi_title_native']) ? (string)$row['mi_title_native'] : null,
                isset($row['mi_synopsis']) ? (string)$row['mi_synopsis'] : null,
                isset($row['mi_cover_image']) ? (string)$row['mi_cover_image'] : null,
                isset($row['mi_banner_image']) ? (string)$row['mi_banner_image'] : null,
                isset($row['mi_episodes']) ? (int)$row['mi_episodes'] : null,
                isset($row['mi_chapters']) ? (float)$row['mi_chapters'] : null,
                isset($row['mi_volumes']) ? (int)$row['mi_volumes'] : null,
                isset($row['mi_duration']) ? (int)$row['mi_duration'] : null,
                isset($row['mi_average_score']) ? (float)$row['mi_average_score'] : null,
                (int)($row['mi_popularity'] ?? 0),
                (bool)($row['mi_is_adult'] ?? 0),
                isset($row['mi_mal_id']) ? (int)$row['mi_mal_id'] : null,
                isset($row['mi_kitsu_id']) ? (string)$row['mi_kitsu_id'] : null,
                isset($row['mi_mangadex_id']) ? (string)$row['mi_mangadex_id'] : null,
                isset($row['mi_mangaupdates_id']) ? (string)$row['mi_mangaupdates_id'] : null,
                isset($row['mi_anilist_id']) ? (int)$row['mi_anilist_id'] : null,
                !empty($row['mi_extra_meta']) ? json_decode((string)$row['mi_extra_meta'], true) : null,
                (string)$row['mi_created_at'],
                (string)$row['mi_updated_at']
            );
            $entry->setMediaItem($item);
        }

        return $entry;
    }

    public static function toParams(MediaEntry $entry): array
    {
        return [
            'tenant_id' => $entry->getTenantId(),
            'user_id' => $entry->getUserId(),
            'media_item_id' => $entry->getMediaItemId(),
            'status' => $entry->getStatus()->value,
            'score' => $entry->getScore(),
            'progress_episodes' => $entry->getProgressEpisodes(),
            'progress_chapters' => $entry->getProgressChapters(),
            'progress_volumes' => $entry->getProgressVolumes(),
            'start_date' => $entry->getStartDate(),
            'finish_date' => $entry->getFinishDate(),
            'notes' => $entry->getNotes(),
            'is_private' => $entry->isPrivate() ? 1 : 0,
            'rewatch_count' => $entry->getRewatchCount(),
            'created_at' => $entry->getCreatedAt(),
            'updated_at' => $entry->getUpdatedAt(),
        ];
    }
}
