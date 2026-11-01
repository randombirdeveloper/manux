<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\JoinClause;
use App\Database\Query\QueryBuilder;
use App\Domain\Enums\UserStatus;
use App\Modules\Discovery\Application\Port\OmniSearchQueryPortInterface;
use PDO;
use Throwable;

final class DatabaseOmniSearchQueryPort implements OmniSearchQueryPortInterface
{
    private Connection|PDO|MemoryPdo $connection;

    public function __construct(?object $connection = null)
    {
        if ($connection instanceof Connection || $connection instanceof PDO || $connection instanceof MemoryPdo) {
            $this->connection = $connection;
        } else {
            $this->connection = function_exists('app') && app()->has(Connection::class)
                ? app(Connection::class)
                : new Connection();
        }
    }

    public function searchThreads(string $likePattern, string $tenantStr, ?array $allowedCategories, int $limit): array
    {
        try {
            $qb = (new QueryBuilder($this->connection))
                ->table('threads')
                ->select('id', 'title', 'slug', 'user_id', 'category_id', 'views', 'created_at', 'updated_at')
                ->whereNull('deleted_at')
                ->where(function (QueryBuilder $q) use ($likePattern): void {
                    $q->where('title', 'LIKE', $likePattern)
                      ->orWhere('content', 'LIKE', $likePattern);
                })
                ->where('is_locked', 0);

            if ($tenantStr !== 'default' && $tenantStr !== '0' && $tenantStr !== '') {
                $qb->where(function (QueryBuilder $q) use ($tenantStr): void {
                    $q->where('tenant_id', '=', $tenantStr)
                      ->orWhere('tenant_id', '=', (int)$tenantStr);
                });
            }

            if (is_array($allowedCategories) && !empty($allowedCategories)) {
                $qb->whereIn('category_id', $allowedCategories);
            }

            return $qb->orderBy('updated_at', 'DESC')
                ->limit($limit)
                ->get();
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    public function searchPosts(string $likePattern, string $tenantStr, ?array $allowedCategories, int $limit): array
    {
        try {
            $qb = (new QueryBuilder($this->connection))
                ->table('posts', 'p')
                ->join('threads', function (JoinClause $j): void {
                    $j->on('t.id', '=', 'p.thread_id')->whereNull('t.deleted_at');
                }, 't')
                ->select('p.id', 'p.thread_id', 'p.user_id', 'p.content', 'p.created_at')
                ->whereNull('p.deleted_at')
                ->where('p.content', 'LIKE', $likePattern);

            if ($tenantStr !== 'default' && $tenantStr !== '0' && $tenantStr !== '') {
                $qb->where(function (QueryBuilder $q) use ($tenantStr): void {
                    $q->where('t.tenant_id', '=', $tenantStr)
                      ->orWhere('t.tenant_id', '=', (int)$tenantStr);
                });
            }

            if (is_array($allowedCategories) && !empty($allowedCategories)) {
                $qb->whereIn('t.category_id', $allowedCategories);
            }

            return $qb->orderBy('p.created_at', 'DESC')
                ->limit($limit)
                ->get();
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    public function searchAnimeSchedules(string $likePattern, string $tenantStr, int $limit): array
    {
        try {
            $qb = (new QueryBuilder($this->connection))
                ->table('anime_airing_schedules')
                ->select('id', 'title', 'romaji_title', 'broadcast_day', 'synopsis', 'banner_url')
                ->where(function (QueryBuilder $q) use ($likePattern): void {
                    $q->where('title', 'LIKE', $likePattern)
                      ->orWhere('romaji_title', 'LIKE', $likePattern)
                      ->orWhere('synopsis', 'LIKE', $likePattern);
                });

            if ($tenantStr !== 'default' && $tenantStr !== '0' && $tenantStr !== '') {
                $qb->where(function (QueryBuilder $q) use ($tenantStr): void {
                    $q->where('tenant_id', '=', $tenantStr);
                    if ($tenantStr === '1') {
                        $q->orWhere('tenant_id', '=', 'default');
                    }
                });
            }

            return $qb->limit($limit)->get();
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    public function searchUsers(string $likePattern, int $limit): array
    {
        try {
            return (new QueryBuilder($this->connection))
                ->table('users')
                ->select('id', 'username')
                ->where('username', 'LIKE', $likePattern)
                ->where('status', '=', UserStatus::ACTIVE->value)
                ->limit($limit)
                ->get();
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return [];
        }
    }
}
