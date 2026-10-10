<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence;

use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaCustomList;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaCustomListItem;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaItem;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaFormat;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaSeason;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaStatus;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaType;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaVisibility;

final class MediaCustomListHydrator
{
    public static function hydrateList(array $row): MediaCustomList
    {
        return new MediaCustomList(
            (int)$row['id'],
            (string)$row['tenant_id'],
            (int)$row['user_id'],
            (string)$row['title'],
            (string)$row['slug'],
            isset($row['description']) ? (string)$row['description'] : null,
            MediaVisibility::from((string)$row['visibility']),
            (bool)($row['is_ranked'] ?? 0),
            (int)($row['entries_count'] ?? 0),
            (string)$row['created_at'],
            (string)$row['updated_at'],
            isset($row['cover_image_path']) ? (string)$row['cover_image_path'] : null,
            isset($row['cover_entry_id']) && (int)$row['cover_entry_id'] > 0 ? (int)$row['cover_entry_id'] : null
        );
    }

    public static function hydrateItem(array $row): MediaCustomListItem
    {
        $item = new MediaCustomListItem(
            (int)$row['id'],
            (int)$row['list_id'],
            (int)$row['media_item_id'],
            (int)$row['position'],
            isset($row['notes']) ? (string)$row['notes'] : null,
            (string)$row['created_at']
        );

        if (isset($row['mi_type'])) {
            $mediaItem = new MediaItem(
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
            $item->setMediaItem($mediaItem);
        }

        return $item;
    }
}
