<?php

declare(strict_types=1);

namespace App\Services;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Thread;
use App\Domain\Enums\ThreadFilterStatus;
use App\Domain\Enums\ThreadSortMode;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Plugins\AttachmentPlugin\Entities\Attachment;

final class DiscussionMemoryQueryExecutor
{
    public function __construct(
        private readonly ?EntityStoreInterface $entityStore = null,
        private readonly ?ThreadRepositoryInterface $threads = null,
        private readonly ?PostRepositoryInterface $posts = null
    ) {
    }

    public function execute(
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
