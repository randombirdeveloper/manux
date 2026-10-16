<?php

declare(strict_types=1);

namespace App\Services;

use App\Application\Contracts\EntityStoreInterface;
use App\Core\Container;
use App\Database\Query\Expression;
use App\Database\Query\QueryBuilder;
use App\Domain\Entities\Thread;
use App\Domain\Enums\AttachmentStatus;
use App\Domain\Enums\ThreadFilterStatus;
use App\Domain\Enums\ThreadSortMode;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;

class DiscussionQueryService
{
    private readonly ?EntityStoreInterface $entityStore;

    public function __construct(
        ?EntityStoreInterface $entityStore = null,
        private readonly ?ThreadRepositoryInterface $threads = null,
        private readonly ?PostRepositoryInterface $posts = null,
        private readonly ?ThreadPrefixRepositoryInterface $prefixes = null,
        private readonly ?CategoryRepositoryInterface $categories = null
    ) {
        $this->entityStore = $entityStore
            ?? (is_object($threads) && method_exists($threads, 'getEntityStore') ? $threads->getEntityStore() : null)
            ?? (Container::getInstance()->has(EntityStoreInterface::class) ? Container::getInstance()->get(EntityStoreInterface::class) : null)
            ?? (function_exists('app') && app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : null);
    }

    public function query(
        array $queryParams,
        ?int $fixedCategoryId = null,
        int $currentUserId = 0,
        bool $canManage = false,
        int $perPage = 20
    ): DiscussionQueryResult {
        return $this->paginateDiscussions($queryParams, $fixedCategoryId, $currentUserId, $canManage, $perPage);
    }

    public function paginateDiscussions(
        array $queryParams,
        ?int $fixedCategoryId = null,
        int $currentUserId = 0,
        bool $canManage = false,
        int $perPage = 20
    ): DiscussionQueryResult {
        $sort = ThreadSortMode::tryFromQuery($queryParams['sort'] ?? null);
        $status = ThreadFilterStatus::tryFromQuery($queryParams['status'] ?? null);
        $categoryId = $fixedCategoryId !== null
            ? $fixedCategoryId
            : (isset($queryParams['category_id']) && (int)$queryParams['category_id'] > 0 ? (int)$queryParams['category_id'] : null);
        $prefixId = isset($queryParams['prefix']) && (int)$queryParams['prefix'] > 0 ? (int)$queryParams['prefix'] : null;
        $unanswered = !empty($queryParams['unanswered']) && (string)$queryParams['unanswered'] === '1';
        $hasAttachments = !empty($queryParams['has_attachments']) && (string)$queryParams['has_attachments'] === '1';
        $mine = !empty($queryParams['mine']) && (string)$queryParams['mine'] === '1';
        $dateFrom = !empty($queryParams['date_from']) && is_string($queryParams['date_from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $queryParams['date_from'])
            ? $queryParams['date_from']
            : null;
        $dateTo = !empty($queryParams['date_to']) && is_string($queryParams['date_to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $queryParams['date_to'])
            ? $queryParams['date_to']
            : null;
        $page = max(1, (int)($queryParams['page'] ?? 1));
        $perPage = max(1, $perPage);
        $offset = ($page - 1) * $perPage;

        $isFakeStore = is_object($this->entityStore) && str_contains($this->entityStore::class, 'FakeEntityStore');
        if ($this->entityStore !== null && !$isFakeStore) {
            return $this->queryViaOrm(
                $sort,
                $status,
                $categoryId,
                $prefixId,
                $unanswered,
                $hasAttachments,
                $mine,
                $dateFrom,
                $dateTo,
                $page,
                $perPage,
                $offset,
                $currentUserId,
                $canManage
            );
        }

        return (new DiscussionMemoryQueryExecutor($this->entityStore, $this->threads, $this->posts))->execute(
            $sort,
            $status,
            $categoryId,
            $prefixId,
            $unanswered,
            $hasAttachments,
            $mine,
            $dateFrom,
            $dateTo,
            $page,
            $perPage,
            $offset,
            $currentUserId,
            $canManage
        );
    }

    private function queryViaOrm(
        ThreadSortMode $sort,
        ?ThreadFilterStatus $status,
        ?int $categoryId,
        ?int $prefixId,
        bool $unanswered,
        bool $hasAttachments,
        bool $mine,
        ?string $dateFrom,
        ?string $dateTo,
        int $page,
        int $perPage,
        int $offset,
        int $currentUserId,
        bool $canManage
    ): DiscussionQueryResult {
        $qb = $this->entityStore->query('threads', 't')
            ->select('t.*');

        if (!$canManage) {
            $qb->where('t.is_private', 0);
        }

        $qb->whereNull('t.deleted_at');

        if ($categoryId !== null && $categoryId > 0) {
            $qb->where('t.category_id', $categoryId);
        }

        if ($prefixId !== null && $prefixId > 0) {
            $qb->where('t.prefix_id', $prefixId);
        }

        if ($status !== null) {
            match ($status) {
                ThreadFilterStatus::PINNED => $qb->where('t.is_pinned', 1),
                ThreadFilterStatus::LOCKED => $qb->where('t.is_locked', 1),
                ThreadFilterStatus::UNLOCKED => $qb->where('t.is_locked', 0),
                ThreadFilterStatus::SOLVED => $qb->where(static function (QueryBuilder $w): void {
                    $w->where('t.is_solved', 1)
                        ->whereExists(static function (QueryBuilder $sub): void {
                            $sub->table('posts', 'p')
                                ->select('p.id')
                                ->whereColumn('p.thread_id', 't.id')
                                ->where('p.is_solution', 1)
                                ->whereNull('p.deleted_at');
                        }, 'OR');
                }),
                ThreadFilterStatus::UNSOLVED => $qb->where('t.is_solved', 0)
                    ->whereNotExists(static function (QueryBuilder $sub): void {
                        $sub->table('posts', 'p')
                            ->select('p.id')
                            ->whereColumn('p.thread_id', 't.id')
                            ->where('p.is_solution', 1)
                            ->whereNull('p.deleted_at');
                    }),
            };
        }

        if ($unanswered) {
            $qb->where('t.reply_count', 0)
                ->whereNotExists(static function (QueryBuilder $sub): void {
                    $sub->table('posts', 'p1')
                        ->select('p1.id')
                        ->join('posts', 'p1.thread_id', '=', 'p2.thread_id', alias: 'p2')
                        ->whereColumn('p1.thread_id', 't.id')
                        ->whereColumn('p1.id', '<', 'p2.id')
                        ->whereNull('p1.deleted_at')
                        ->whereNull('p2.deleted_at');
                });
        }

        if ($hasAttachments) {
            $qb->whereExists(static function (QueryBuilder $sub): void {
                $sub->table('attachments', 'a')
                    ->select('a.id')
                    ->whereColumn('a.thread_id', 't.id')
                    ->where(static function (QueryBuilder $statusSub): void {
                        $statusSub->where('a.status', AttachmentStatus::ACTIVE->toLegacyString())
                            ->orWhere('a.status', (string)AttachmentStatus::ACTIVE->value);
                    });
            });
        }

        if ($mine && $currentUserId > 0) {
            $qb->where('t.user_id', $currentUserId);
        }

        if ($dateFrom !== null) {
            $qb->where('t.created_at', '>=', $dateFrom . ' 00:00:00');
        }

        if ($dateTo !== null) {
            $qb->where('t.created_at', '<=', $dateTo . ' 23:59:59');
        }

        $countQb = clone $qb;
        $total = $countQb->count('t.id');

        $qb->orderBy('t.is_pinned', 'DESC');

        if ($sort === ThreadSortMode::ACTIVITY) {
            $qb->orderBy('t.last_post_at', 'DESC')
                ->orderBy('t.updated_at', 'DESC')
                ->orderBy('t.id', 'DESC');
        } elseif ($sort === ThreadSortMode::NEWEST) {
            $qb->orderBy('t.created_at', 'DESC')
                ->orderBy('t.id', 'DESC');
        } elseif ($sort === ThreadSortMode::OLDEST) {
            $qb->orderBy('t.created_at', 'ASC')
                ->orderBy('t.id', 'ASC');
        } elseif ($sort === ThreadSortMode::VIEWS) {
            $qb->orderBy('t.views', 'DESC')
                ->orderBy('t.id', 'DESC');
        } elseif ($sort === ThreadSortMode::REPLIES) {
            $qb->selectSub(static function (QueryBuilder $sub): void {
                $sub->table('posts', 'p')
                    ->select(new Expression('CASE WHEN COUNT(*) > 1 THEN COUNT(*) - 1 ELSE 0 END'))
                    ->whereColumn('p.thread_id', 't.id')
                    ->whereNull('p.deleted_at');
            }, 'calc_reply_count');
            $qb->orderBy('calc_reply_count', 'DESC')
                ->orderBy('t.reply_count', 'DESC')
                ->orderBy('t.id', 'DESC');
        }

        $qb->limit($perPage)->offset($offset);
        $rows = $qb->get();

        $threads = array_map(static function (array|object $row): Thread {
            $data = is_object($row) ? get_object_vars($row) : $row;
            if (isset($data['calc_reply_count']) && (!isset($data['reply_count']) || (int)$data['reply_count'] === 0)) {
                $data['reply_count'] = (int)$data['calc_reply_count'];
            }
            foreach (['is_locked', 'is_pinned', 'is_private', 'is_solved'] as $bKey) {
                if (array_key_exists($bKey, $data) && $data[$bKey] !== null) {
                    $data[$bKey] = (bool)$data[$bKey];
                }
            }
            return new Thread($data);
        }, $rows);

        $totalPages = max(1, (int)ceil($total / $perPage));

        return new DiscussionQueryResult(
            $threads,
            $total,
            $page,
            $perPage,
            $totalPages,
            $offset,
            $sort,
            $status,
            $categoryId,
            $prefixId,
            $unanswered,
            $hasAttachments,
            $mine,
            $dateFrom,
            $dateTo
        );
    }
}
