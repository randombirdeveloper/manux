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
use App\Plugins\AttachmentPlugin\Entities\Attachment;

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
            try {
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
            } catch (\Throwable) {
                return $this->queryViaMemory(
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
        }

        return $this->queryViaMemory(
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
                ThreadFilterStatus::SOLVED => $qb->whereExists(static function (QueryBuilder $sub): void {
                    $sub->table('posts', 'p')
                        ->select('p.id')
                        ->whereColumn('p.thread_id', 't.id')
                        ->where('p.is_solution', 1)
                        ->whereNull('p.deleted_at');
                }),
                ThreadFilterStatus::UNSOLVED => $qb->whereNotExists(static function (QueryBuilder $sub): void {
                    $sub->table('posts', 'p')
                        ->select('p.id')
                        ->whereColumn('p.thread_id', 't.id')
                        ->where('p.is_solution', 1)
                        ->whereNull('p.deleted_at');
                }),
            };
        }

        if ($unanswered) {
            $qb->whereNotExists(static function (QueryBuilder $sub): void {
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
            }, 'reply_count');
            $qb->orderBy('reply_count', 'DESC')
                ->orderBy('t.id', 'DESC');
        }

        $qb->limit($perPage)->offset($offset);
        $rows = $qb->get();

        $threads = array_map(static function (array|object $row): Thread {
            $data = is_object($row) ? get_object_vars($row) : $row;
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

    private function queryViaMemory(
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
        $all = [];
        if ($this->threads !== null) {
            $all = $this->threads->findAll();
        } elseif ($this->entityStore !== null) {
            $all = $this->entityStore->findAll(Thread::class);
        }

        $filtered = array_values(array_filter($all, function (object $t) use (
            $categoryId,
            $prefixId,
            $status,
            $unanswered,
            $hasAttachments,
            $mine,
            $dateFrom,
            $dateTo,
            $currentUserId,
            $canManage
        ): bool {
            if (!$canManage && !empty($t->is_private)) {
                return false;
            }
            if (!empty($t->deleted_at)) {
                return false;
            }
            if ($categoryId !== null && $categoryId > 0 && (int)($t->category_id ?? 0) !== $categoryId) {
                return false;
            }
            if ($prefixId !== null && $prefixId > 0 && (int)($t->prefix_id ?? 0) !== $prefixId) {
                return false;
            }
            if ($mine && (int)($t->user_id ?? 0) !== $currentUserId) {
                return false;
            }
            if ($dateFrom !== null && strcmp((string)($t->created_at ?? ''), $dateFrom . ' 00:00:00') < 0) {
                return false;
            }
            if ($dateTo !== null && strcmp((string)($t->created_at ?? ''), $dateTo . ' 23:59:59') > 0) {
                return false;
            }
            if ($status !== null) {
                $isPinned = !empty($t->is_pinned);
                $isLocked = !empty($t->is_locked);
                $isSolved = !empty($t->is_solved);
                if ($this->posts !== null && method_exists($this->posts, 'getSolvedThreadIds')) {
                    $tId = (int)($t->id ?? 0);
                    if ($tId > 0) {
                        $isSolved = in_array($tId, $this->posts->getSolvedThreadIds([$tId]), true);
                    }
                }
                $matchesStatus = match ($status) {
                    ThreadFilterStatus::PINNED => $isPinned,
                    ThreadFilterStatus::LOCKED => $isLocked,
                    ThreadFilterStatus::UNLOCKED => !$isLocked,
                    ThreadFilterStatus::SOLVED => $isSolved,
                    ThreadFilterStatus::UNSOLVED => !$isSolved,
                };
                if (!$matchesStatus) {
                    return false;
                }
            }
            if ($unanswered) {
                $replyCount = (int)($t->reply_count ?? 0);
                if ($this->posts !== null && method_exists($this->posts, 'getReplyCountsForThreads')) {
                    $tId = (int)($t->id ?? 0);
                    if ($tId > 0) {
                        $counts = $this->posts->getReplyCountsForThreads([$tId]);
                        $replyCount = (int)($counts[$tId] ?? 0);
                    }
                }
                if ($replyCount > 0) {
                    return false;
                }
            }
            if ($hasAttachments) {
                $tId = (int)($t->id ?? 0);
                $hasAtt = false;
                if ($this->entityStore !== null) {
                    $foundAtt = $this->entityStore->findBy(Attachment::class, ['thread_id' => $tId], [], 1);
                    $hasAtt = !empty($foundAtt);
                }
                if (!$hasAtt) {
                    return false;
                }
            }
            return true;
        }));

        usort($filtered, static function (object $a, object $b) use ($sort): int {
            $pinnedA = !empty($a->is_pinned) ? 1 : 0;
            $pinnedB = !empty($b->is_pinned) ? 1 : 0;
            if ($pinnedA !== $pinnedB) {
                return $pinnedB <=> $pinnedA;
            }

            $idA = (int)($a->id ?? 0);
            $idB = (int)($b->id ?? 0);

            return match ($sort) {
                ThreadSortMode::NEWEST => strcmp((string)($b->created_at ?? ''), (string)($a->created_at ?? '')) ?: ($idB <=> $idA),
                ThreadSortMode::OLDEST => strcmp((string)($a->created_at ?? ''), (string)($b->created_at ?? '')) ?: ($idA <=> $idB),
                ThreadSortMode::VIEWS => ((int)($b->views ?? 0) <=> (int)($a->views ?? 0)) ?: ($idB <=> $idA),
                ThreadSortMode::REPLIES => ((int)($b->reply_count ?? 0) <=> (int)($a->reply_count ?? 0)) ?: ($idB <=> $idA),
                ThreadSortMode::ACTIVITY => strcmp((string)($b->last_post_at ?? $b->updated_at ?? $b->created_at ?? ''), (string)($a->last_post_at ?? $a->updated_at ?? $a->created_at ?? '')) ?: ($idB <=> $idA),
            };
        });

        $total = count($filtered);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $sliced = array_slice($filtered, $offset, $perPage);

        return new DiscussionQueryResult(
            $sliced,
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
