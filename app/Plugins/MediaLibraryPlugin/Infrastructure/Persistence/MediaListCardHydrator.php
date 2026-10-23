<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence;

use App\Plugins\MediaLibraryPlugin\Application\DTOs\MediaListCardDTO;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaListKind;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaListProfile;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaVisibility;

final class MediaListCardHydrator
{
    public static function hydrate(array $row): MediaListCardDTO
    {
        $kind = MediaListKind::from((string)$row['list_kind']);
        $visibility = MediaVisibility::from((string)$row['visibility']);
        $animeCount = (int)$row['anime_count'];
        $mangaCount = (int)$row['manga_count'];
        $mediaProfile = MediaListProfile::fromCounts($animeCount, $mangaCount);

        $ownerId = (int)$row['owner_user_id'];
        $username = (string)$row['username'];
        $rawAvatar = !empty($row['user_avatar']) ? trim((string)$row['user_avatar']) : '';
        $avatar = $rawAvatar !== '' ? \App\Core\UploadPathConfig::getAvatarUrl($rawAvatar) : null;
        if ($avatar === '') {
            $avatar = null;
        }

        $profileUrl = function_exists('route')
            ? route('user.profile', ['username' => $username, 'id' => $ownerId])
            : ('/u/' . $username . '-' . $ownerId);

        $slugOrId = !empty($row['slug']) ? (string)$row['slug'] : (string)$row['list_id'];
        if ($kind === MediaListKind::COLLECTION) {
            $detailUrl = function_exists('route')
                ? route('media.collections.show', ['id' => $slugOrId])
                : ('/collections/' . $slugOrId);
        } else {
            $detailUrl = function_exists('route')
                ? route('media.tierlists.show', ['id' => $slugOrId])
                : ('/tier-lists/' . $slugOrId);
        }

        return new MediaListCardDTO(
            $kind,
            (int)$row['list_id'],
            localized_value((string)$row['title']),
            (string)$row['slug'],
            $row['description'] !== null ? localized_value((string)$row['description']) : null,
            $visibility,
            !empty($row['cover_image_path']) ? (string)$row['cover_image_path'] : null,
            !empty($row['cover_entry_id']) ? (int)$row['cover_entry_id'] : null,
            (int)$row['entries_count'],
            $animeCount,
            $mangaCount,
            $mediaProfile,
            (int)$row['like_count'],
            (bool)($row['is_liked_by_viewer'] ?? false),
            [
                'id' => $ownerId,
                'username' => $username,
                'avatar' => $rawAvatar !== '' ? $rawAvatar : null,
                'avatar_url' => $avatar,
                'profile_url' => $profileUrl,
            ],
            $detailUrl,
            (string)$row['created_at'],
            (string)$row['updated_at'],
            isset($row['preview_posters']) && is_array($row['preview_posters']) ? $row['preview_posters'] : [],
            !empty($row['has_custom_banner'])
        );
    }
}
