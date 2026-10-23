<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence;

use App\Database\Query\Expression;
use App\Database\Query\QueryBuilder;
use App\Plugins\MediaLibraryPlugin\Application\DTOs\MediaListDiscoveryFilters;

final class MediaListDiscoveryQueryBuilder
{
    public static function applyWhere(
        QueryBuilder $qb,
        MediaListDiscoveryFilters $filters,
        int $viewerUserId,
        ?int $ownerUserId,
        string $tenantId,
        bool $tierListsAvailable
    ): void {
        $qb->where('idx.tenant_id', '=', $tenantId)
           ->whereNotNull('u.id');

        if ($ownerUserId !== null) {
            $qb->where('idx.owner_user_id', '=', $ownerUserId);
        } else {
            $qb->where('idx.visibility', '!=', 'private')
               ->whereNull('u.deleted_at')
               ->where(function (QueryBuilder $q): void {
                   $q->where('u.status', '=', 1)->orWhere('u.is_active', '=', 1);
               });
        }

        if ($filters->getKind() === 'collection') {
            $qb->where('idx.list_kind', '=', 'collection');
        } elseif ($filters->getKind() === 'tier') {
            $qb->where('idx.list_kind', '=', 'tier');
        } elseif (!$tierListsAvailable) {
            $qb->where('idx.list_kind', '=', 'collection');
        }

        if ($filters->getMediaProfile() === 'anime') {
            $qb->whereColumn('idx.anime_count', '>', 'idx.manga_count');
        } elseif ($filters->getMediaProfile() === 'manga') {
            $qb->whereColumn('idx.manga_count', '>', 'idx.anime_count');
        } elseif ($filters->getMediaProfile() === 'mixed') {
            $qb->whereColumn('idx.anime_count', '=', 'idx.manga_count')
               ->where('idx.anime_count', '>', 0);
        } elseif ($filters->getMediaProfile() === 'empty') {
            $qb->where('idx.anime_count', '=', 0)
               ->where('idx.manga_count', '=', 0);
        }

        if ($filters->getVisibility() === 'public') {
            $qb->where('idx.visibility', '=', 'public');
        } elseif ($filters->getVisibility() === 'friends_only') {
            $qb->where('idx.visibility', '=', 'friends_only');
        }

        $query = $filters->getQuery();
        if ($query !== null && trim($query) !== '') {
            $qVal = '%' . trim($query) . '%';
            if ($ownerUserId !== null) {
                $qb->where(function (QueryBuilder $q) use ($qVal): void {
                    $q->where('idx.title', 'LIKE', $qVal)
                      ->orWhere('idx.description', 'LIKE', $qVal);
                });
            } else {
                $qb->where(function (QueryBuilder $q) use ($qVal): void {
                    $q->where('idx.title', 'LIKE', $qVal)
                      ->orWhere('idx.description', 'LIKE', $qVal)
                      ->orWhere('u.username', 'LIKE', $qVal);
                });
            }
        }

        if ($ownerUserId === null) {
            if ($viewerUserId <= 0) {
                $qb->where('idx.visibility', '=', 'public')
                   ->where(function (QueryBuilder $pQ): void {
                       $pQ->whereNull('ups.profile_visibility')
                          ->orWhere('ups.profile_visibility', '=', 'everyone');
                   });
            } else {
                $qb->where(function (QueryBuilder $q) use ($viewerUserId): void {
                    $q->where('idx.owner_user_id', '=', $viewerUserId)
                      ->orWhere(function (QueryBuilder $sub) use ($viewerUserId): void {
                          $sub->where(function (QueryBuilder $pQ): void {
                              $pQ->whereNull('ups.profile_visibility')
                                 ->orWhere('ups.profile_visibility', '!=', 'nobody');
                          })->where(function (QueryBuilder $vQ) use ($viewerUserId): void {
                              $vQ->where(function (QueryBuilder $pubQ): void {
                                  $pubQ->where('idx.visibility', '=', 'public')
                                       ->where(function (QueryBuilder $pQ): void {
                                           $pQ->whereNull('ups.profile_visibility')
                                              ->orWhere('ups.profile_visibility', '=', 'everyone');
                                       });
                              })->orWhere(function (QueryBuilder $frQ) use ($viewerUserId): void {
                                  $frQ->whereExists(function (QueryBuilder $exQ) use ($viewerUserId): void {
                                      $exQ->table('user_friendships', 'uf')
                                          ->select(new Expression('1'))
                                          ->where(function (QueryBuilder $pairQ) use ($viewerUserId): void {
                                              $pairQ->where(function (QueryBuilder $dir1) use ($viewerUserId): void {
                                                  $dir1->where('uf.requester_id', '=', $viewerUserId)
                                                       ->whereColumn('uf.addressee_id', '=', 'idx.owner_user_id');
                                              })->orWhere(function (QueryBuilder $dir2) use ($viewerUserId): void {
                                                  $dir2->whereColumn('uf.requester_id', '=', 'idx.owner_user_id')
                                                       ->where('uf.addressee_id', '=', $viewerUserId);
                                              });
                                          })
                                          ->where(function (QueryBuilder $stQ): void {
                                              $stQ->where('uf.status', '=', 1)
                                                  ->orWhere('uf.status', '=', 'accepted');
                                          });
                                  })
                                  ->whereIn('idx.visibility', ['public', 'friends_only'])
                                  ->where(function (QueryBuilder $pQ): void {
                                      $pQ->whereNull('ups.profile_visibility')
                                         ->orWhereIn('ups.profile_visibility', ['everyone', 'friends']);
                                  });
                              });
                          });
                      });
                });
            }
        } elseif ($viewerUserId !== $ownerUserId) {
            $qb->where('idx.visibility', '!=', 'private');
            if ($viewerUserId <= 0) {
                $qb->where('idx.visibility', '=', 'public')
                   ->where(function (QueryBuilder $pQ): void {
                       $pQ->whereNull('ups.profile_visibility')
                          ->orWhere('ups.profile_visibility', '=', 'everyone');
                   });
            } else {
                $qb->where(function (QueryBuilder $sub) use ($viewerUserId): void {
                    $sub->where(function (QueryBuilder $pQ): void {
                        $pQ->whereNull('ups.profile_visibility')
                           ->orWhere('ups.profile_visibility', '!=', 'nobody');
                    })->where(function (QueryBuilder $vQ) use ($viewerUserId): void {
                        $vQ->where(function (QueryBuilder $pubQ): void {
                            $pubQ->where('idx.visibility', '=', 'public')
                                 ->where(function (QueryBuilder $pQ): void {
                                     $pQ->whereNull('ups.profile_visibility')
                                        ->orWhere('ups.profile_visibility', '=', 'everyone');
                                 });
                        })->orWhere(function (QueryBuilder $frQ) use ($viewerUserId): void {
                            $frQ->whereExists(function (QueryBuilder $exQ) use ($viewerUserId): void {
                                $exQ->table('user_friendships', 'uf')
                                    ->select(new Expression('1'))
                                    ->where(function (QueryBuilder $pairQ) use ($viewerUserId): void {
                                        $pairQ->where(function (QueryBuilder $dir1) use ($viewerUserId): void {
                                            $dir1->where('uf.requester_id', '=', $viewerUserId)
                                                 ->whereColumn('uf.addressee_id', '=', 'idx.owner_user_id');
                                        })->orWhere(function (QueryBuilder $dir2) use ($viewerUserId): void {
                                            $dir2->whereColumn('uf.requester_id', '=', 'idx.owner_user_id')
                                                 ->where('uf.addressee_id', '=', $viewerUserId);
                                        });
                                    })
                                    ->where(function (QueryBuilder $stQ): void {
                                        $stQ->where('uf.status', '=', 1)
                                            ->orWhere('uf.status', '=', 'accepted');
                                    });
                            })
                            ->whereIn('idx.visibility', ['public', 'friends_only'])
                            ->where(function (QueryBuilder $pQ): void {
                                $pQ->whereNull('ups.profile_visibility')
                                   ->orWhereIn('ups.profile_visibility', ['everyone', 'friends']);
                            });
                        });
                    });
                });
            }
        }
    }

    public static function applySort(QueryBuilder $qb, string $sort): void
    {
        match ($sort) {
            'created_desc' => $qb->orderBy('idx.created_at', 'DESC')->orderBy('idx.id', 'DESC'),
            'likes_desc' => $qb->orderBy('idx.like_count', 'DESC')->orderBy('idx.updated_at', 'DESC')->orderBy('idx.id', 'DESC'),
            'items_desc' => $qb->orderBy('idx.entries_count', 'DESC')->orderBy('idx.updated_at', 'DESC')->orderBy('idx.id', 'DESC'),
            default => $qb->orderBy('idx.updated_at', 'DESC')->orderBy('idx.id', 'DESC'),
        };
    }
}

