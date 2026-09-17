<?php

declare(strict_types=1);

namespace App\Application\Admin\Topics;

use App\Domain\Entities\Thread;
use App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Shared\Application\Transaction\TransactionManagerInterface;

final class TopicCommandService
{
    public function __construct(
        private readonly ThreadRepositoryInterface $threads,
        private readonly ThreadPrefixRepositoryInterface $prefixes,
        private readonly ?TransactionManagerInterface $transactionManager = null
    ) {
    }

    public function createTopic(
        string $title,
        int $categoryId,
        int $userId,
        ?int $prefixId,
        string $content,
        bool $isLocked,
        bool $isPinned
    ): Thread {
        return $this->transactional(function () use ($title, $categoryId, $userId, $prefixId, $content, $isLocked, $isPinned): Thread {
            $thread = new Thread();
            $thread->title = $title;
            $thread->slug = 'tmp-' . bin2hex(random_bytes(16));
            $thread->category_id = $categoryId;
            $thread->user_id = $userId;
            $thread->prefix_id = $prefixId;
            $thread->content = $content;
            $thread->views = 0;
            $thread->is_locked = $isLocked;
            $thread->is_pinned = $isPinned;

            if ($prefixId !== null && $prefixId > 0) {
                $prefix = $this->prefixes->find($prefixId);
                if ($prefix !== null) {
                    if (!empty($prefix->auto_lock)) {
                        $thread->is_locked = true;
                    }
                    if (!empty($prefix->auto_pin)) {
                        $thread->is_pinned = true;
                    }
                }
            }

            $this->threads->save($thread);
            $thread->slug = \App\Services\ThreadSlugService::generate($thread->title, (int)$thread->id);
            $this->threads->save($thread);
            return $thread;
        });
    }

    public function updateTopic(int $id, array $attributes): ?Thread
    {
        return $this->transactional(function () use ($id, $attributes): ?Thread {
            $thread = $this->threads->find($id);
            if (!$thread instanceof Thread) {
                return null;
            }

            if (isset($attributes['title']) && is_string($attributes['title']) && trim($attributes['title']) !== '') {
                $thread->title = trim($attributes['title']);
                $thread->slug = \App\Services\ThreadSlugService::generate($thread->title, (int)$thread->id);
            }
            if (isset($attributes['category_id'])) {
                $thread->category_id = (int)$attributes['category_id'];
            }
            if (isset($attributes['user_id'])) {
                $thread->user_id = (int)$attributes['user_id'];
            }
            if (array_key_exists('prefix_id', $attributes)) {
                $thread->prefix_id = !empty($attributes['prefix_id']) ? (int)$attributes['prefix_id'] : null;
            }
            if (isset($attributes['content'])) {
                $thread->content = (string)$attributes['content'];
            }
            if (isset($attributes['is_locked'])) {
                $thread->is_locked = (bool)$attributes['is_locked'];
            }
            if (isset($attributes['is_pinned'])) {
                $thread->is_pinned = (bool)$attributes['is_pinned'];
            }
            $thread->updated_at = date('Y-m-d H:i:s');

            $this->threads->save($thread);
            return $thread;
        });
    }

    public function toggleLock(int $threadId): ?Thread
    {
        return $this->transactional(function () use ($threadId): ?Thread {
            $thread = $this->threads->find($threadId);
            if (!$thread instanceof Thread) {
                return null;
            }

            $thread->is_locked = !$thread->is_locked;
            $thread->updated_at = date('Y-m-d H:i:s');
            $this->threads->save($thread);
            return $thread;
        });
    }

    public function setLock(int $threadId, bool $isLocked): bool
    {
        return $this->transactional(function () use ($threadId, $isLocked): bool {
            $thread = $this->threads->find($threadId);
            if (!$thread instanceof Thread) {
                return false;
            }

            $thread->is_locked = $isLocked;
            $thread->updated_at = date('Y-m-d H:i:s');
            $this->threads->save($thread);
            return true;
        });
    }

    public function togglePin(int $threadId): ?Thread
    {
        return $this->transactional(function () use ($threadId): ?Thread {
            $thread = $this->threads->find($threadId);
            if (!$thread instanceof Thread) {
                return null;
            }

            $thread->is_pinned = !$thread->is_pinned;
            $thread->updated_at = date('Y-m-d H:i:s');
            $this->threads->save($thread);
            return $thread;
        });
    }

    public function deleteTopic(int $threadId): bool
    {
        return $this->transactional(function () use ($threadId): bool {
            $thread = $this->threads->find($threadId);
            if (!$thread instanceof Thread) {
                return false;
            }

            $this->threads->delete($thread);
            return true;
        });
    }

    public function bulkAction(string $action, array $ids, ?int $targetUserId = null): int
    {
        return $this->transactional(function () use ($action, $ids, $targetUserId): int {
            $count = 0;
            foreach ($ids as $rawId) {
                $id = (int)$rawId;
                $thread = $this->threads->find($id);
                if (!$thread instanceof Thread) {
                    continue;
                }

                if ($action === 'lock') {
                    $thread->is_locked = true;
                    $thread->updated_at = date('Y-m-d H:i:s');
                    $this->threads->save($thread);
                    $count++;
                } elseif ($action === 'unlock') {
                    $thread->is_locked = false;
                    $thread->updated_at = date('Y-m-d H:i:s');
                    $this->threads->save($thread);
                    $count++;
                } elseif ($action === 'transfer_owner' && $targetUserId !== null && $targetUserId > 0) {
                    $thread->user_id = $targetUserId;
                    $thread->updated_at = date('Y-m-d H:i:s');
                    $this->threads->save($thread);
                    $count++;
                } elseif ($action === 'trash' || $action === 'delete') {
                    $this->threads->delete($thread);
                    $count++;
                }
            }
            return $count;
        });
    }

    private function transactional(callable $callback): mixed
    {
        if ($this->transactionManager !== null) {
            return $this->transactionManager->transactional($callback);
        }
        return $callback();
    }
}
