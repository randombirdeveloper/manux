<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\QueryBuilderInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\Query\JoinClause;
use App\Modules\Engagement\Application\Port\ContinueHubQueryPortInterface;
use Throwable;

final class DatabaseContinueHubQueryPort implements ContinueHubQueryPortInterface
{
    private EntityStoreInterface $em;

    public function __construct(?object $em = null)
    {
        $this->em = $em instanceof EntityStoreInterface
            ? $em
            : (function_exists('app') && app()->has(EntityStoreInterface::class)
                ? app(EntityStoreInterface::class)
                : new EntityManager(new Connection()));
    }

    public function getInProgressReads(int $userId, string $tenantId): array
    {
        try {
            return $this->em->query('read_positions', 'rp')
                ->join('threads', 't.id', '=', 'rp.thread_id', 't')
                ->select('t.id', 't.title', 't.slug', 't.views', 'rp.last_read_post_id', 'rp.updated_at')
                ->where('rp.user_id', $userId)
                ->where('rp.tenant_id', $tenantId)
                ->whereNull('t.deleted_at')
                ->orderBy('rp.updated_at', 'DESC')
                ->limit(10)
                ->get();
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    public function getFollowedUpdates(int $userId, string $tenantId): array
    {
        try {
            return $this->em->query('thread_subscriptions', 'ts')
                ->join('threads', 't.id', '=', 'ts.thread_id', 't')
                ->select('t.id', 't.title', 't.slug', 't.views', 't.updated_at')
                ->where('ts.user_id', $userId)
                ->where('ts.tenant_id', $tenantId)
                ->whereNull('t.deleted_at')
                ->orderBy('t.updated_at', 'DESC')
                ->limit(10)
                ->get();
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    public function getActiveDrafts(int $userId, string $tenantId): array
    {
        try {
            return $this->em->query('thread_drafts')
                ->select('id', 'title', 'category_id', 'updated_at')
                ->where('user_id', $userId)
                ->where('tenant_id', $tenantId)
                ->orderBy('updated_at', 'DESC')
                ->limit(10)
                ->get();
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    public function getUnansweredTopics(int $userId, string $tenantId): array
    {
        try {
            $qb = $this->em->query('threads', 't')
                ->leftJoin('posts', function (JoinClause $j) use ($userId): void {
                    $j->on('p.thread_id', '=', 't.id')
                      ->whereNull('p.deleted_at')
                      ->where('p.user_id', '!=', $userId);
                }, 'p')
                ->select('t.id', 't.title', 't.slug', 't.views', 't.created_at')
                ->where('t.user_id', $userId)
                ->whereNull('t.deleted_at')
                ->whereNull('p.id');

            if ($tenantId === 'default') {
                $qb->where(function (QueryBuilderInterface $q): void {
                    $q->whereNull('t.tenant_id')->orWhere('t.tenant_id', 1);
                });
            } else {
                $qb->where('t.tenant_id', is_numeric($tenantId) ? (int)$tenantId : $tenantId);
            }

            return $qb->orderBy('t.created_at', 'DESC')
                ->limit(10)
                ->get();
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return [];
        }
    }
}
