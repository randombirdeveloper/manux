<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence;

use App\Plugins\MediaLibraryPlugin\Application\DTOs\MediaListDiscoveryFilters;

final class MediaListDiscoveryQueryBuilder
{
    public static function buildWhere(
        MediaListDiscoveryFilters $filters,
        int $viewerUserId,
        ?int $ownerUserId,
        string $tenantId,
        bool $tierListsAvailable
    ): array {
        $where = [
            'idx.tenant_id = :tenant_id',
            'u.id IS NOT NULL',
        ];

        $params = [
            'tenant_id' => $tenantId,
        ];

        if ($ownerUserId !== null) {
            $where[] = 'idx.owner_user_id = :owner_user_id';
            $params['owner_user_id'] = $ownerUserId;
        } else {
            $where[] = "idx.visibility != 'private'";
            $where[] = 'u.deleted_at IS NULL';
            $where[] = '(u.status = 1 OR u.is_active = 1)';
        }

        if ($filters->getKind() === 'collection') {
            $where[] = "idx.list_kind = 'collection'";
        } elseif ($filters->getKind() === 'tier') {
            $where[] = "idx.list_kind = 'tier'";
        } elseif (!$tierListsAvailable) {
            $where[] = "idx.list_kind = 'collection'";
        }

        if ($filters->getMediaProfile() === 'anime') {
            $where[] = 'idx.anime_count > idx.manga_count';
        } elseif ($filters->getMediaProfile() === 'manga') {
            $where[] = 'idx.manga_count > idx.anime_count';
        } elseif ($filters->getMediaProfile() === 'mixed') {
            $where[] = 'idx.anime_count = idx.manga_count AND idx.anime_count > 0';
        } elseif ($filters->getMediaProfile() === 'empty') {
            $where[] = 'idx.anime_count = 0 AND idx.manga_count = 0';
        }

        if ($filters->getVisibility() === 'public') {
            $where[] = "idx.visibility = 'public'";
        } elseif ($filters->getVisibility() === 'friends_only') {
            $where[] = "idx.visibility = 'friends_only'";
        }

        $query = $filters->getQuery();
        if ($query !== null && trim($query) !== '') {
            $qVal = '%' . trim($query) . '%';
            if ($ownerUserId !== null) {
                $where[] = '(idx.title LIKE :query_1 OR idx.description LIKE :query_2)';
                $params['query_1'] = $qVal;
                $params['query_2'] = $qVal;
            } else {
                $where[] = '(idx.title LIKE :query_1 OR idx.description LIKE :query_2 OR u.username LIKE :query_3)';
                $params['query_1'] = $qVal;
                $params['query_2'] = $qVal;
                $params['query_3'] = $qVal;
            }
        }

        if ($ownerUserId === null) {
            if ($viewerUserId <= 0) {
                $where[] = "idx.visibility = 'public'";
                $where[] = "COALESCE(ups.profile_visibility, 'everyone') = 'everyone'";
            } else {
                $params['viewer_user_id_1'] = $viewerUserId;
                $params['viewer_user_id_2'] = $viewerUserId;
                $params['viewer_user_id_3'] = $viewerUserId;
                $where[] = "(
                    idx.owner_user_id = :viewer_user_id_1
                    OR
                    (
                        COALESCE(ups.profile_visibility, 'everyone') != 'nobody'
                        AND (
                            (idx.visibility = 'public' AND COALESCE(ups.profile_visibility, 'everyone') = 'everyone')
                            OR
                            (
                                EXISTS (
                                    SELECT 1 FROM user_friendships uf
                                    WHERE ((uf.requester_id = :viewer_user_id_2 AND uf.addressee_id = idx.owner_user_id)
                                       OR (uf.requester_id = idx.owner_user_id AND uf.addressee_id = :viewer_user_id_3))
                                      AND (uf.status = 1 OR uf.status = 'accepted')
                                )
                                AND idx.visibility IN ('public', 'friends_only')
                                AND COALESCE(ups.profile_visibility, 'everyone') IN ('everyone', 'friends')
                            )
                        )
                    )
                )";
            }
        } elseif ($viewerUserId !== $ownerUserId) {
            $where[] = "idx.visibility != 'private'";
            if ($viewerUserId <= 0) {
                $where[] = "idx.visibility = 'public'";
                $where[] = "COALESCE(ups.profile_visibility, 'everyone') = 'everyone'";
            } else {
                $params['viewer_user_id_1'] = $viewerUserId;
                $params['viewer_user_id_2'] = $viewerUserId;
                $where[] = "(
                    COALESCE(ups.profile_visibility, 'everyone') != 'nobody'
                    AND (
                        (idx.visibility = 'public' AND COALESCE(ups.profile_visibility, 'everyone') = 'everyone')
                        OR
                        (
                            EXISTS (
                                SELECT 1 FROM user_friendships uf
                                WHERE ((uf.requester_id = :viewer_user_id_1 AND uf.addressee_id = idx.owner_user_id)
                                   OR (uf.requester_id = idx.owner_user_id AND uf.addressee_id = :viewer_user_id_2))
                                  AND (uf.status = 1 OR uf.status = 'accepted')
                            )
                            AND idx.visibility IN ('public', 'friends_only')
                            AND COALESCE(ups.profile_visibility, 'everyone') IN ('everyone', 'friends')
                        )
                    )
                )";
            }
        }

        return [implode(' AND ', $where), $params];
    }

    public static function buildSort(string $sort): string
    {
        return match ($sort) {
            'created_desc' => 'idx.created_at DESC, idx.id DESC',
            'likes_desc' => 'idx.like_count DESC, idx.updated_at DESC, idx.id DESC',
            'items_desc' => 'idx.entries_count DESC, idx.updated_at DESC, idx.id DESC',
            default => 'idx.updated_at DESC, idx.id DESC',
        };
    }
}
