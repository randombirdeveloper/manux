<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Domain\Events\ThreadAutoClosedEvent;
use App\Events\EventDispatcher;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;

class AutoCloseInactiveThreadsHandler implements CommandHandlerInterface
{
    private ThreadRepositoryInterface $threads;
    private CategoryRepositoryInterface $categories;
    private ?EventDispatcher $dispatcher;

    public function __construct(
        ?ThreadRepositoryInterface $threads = null,
        ?CategoryRepositoryInterface $categories = null,
        ?EventDispatcher $dispatcher = null
    ) {
        $this->threads = $threads ?? app(ThreadRepositoryInterface::class);
        $this->categories = $categories ?? app(CategoryRepositoryInterface::class);
        $this->dispatcher = $dispatcher ?? (function_exists('app') && app()->has(EventDispatcher::class) ? app(EventDispatcher::class) : null);
    }

    public function handle(object $command): int
    {
        if (!$command instanceof AutoCloseInactiveThreadsCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . AutoCloseInactiveThreadsCommand::class);
        }

        $categories = $command->categoryId !== null
            ? array_filter([$this->categories->find($command->categoryId)])
            : $this->categories->findAll();

        $closedCount = 0;
        $now = time();

        foreach ($categories as $category) {
            if (!$category instanceof Category || $category->auto_close_after_days <= 0) {
                continue;
            }

            $cutoffTime = $now - ($category->auto_close_after_days * 86400);
            $threads = $this->threads->findByCategory((int)$category->id, 500);

            foreach ($threads as $thread) {
                if (!$thread instanceof Thread) {
                    continue;
                }

                if ($thread->is_locked || $thread->is_pinned) {
                    continue;
                }

                $lastActivity = !empty($thread->last_post_at) ? $thread->last_post_at : $thread->created_at;
                $lastActivityTimestamp = strtotime((string)$lastActivity);

                if ($lastActivityTimestamp > 0 && $lastActivityTimestamp < $cutoffTime) {
                    $thread->is_locked = true;
                    $thread->locked_at = date('Y-m-d H:i:s');
                    $thread->lock_reason = 'inactivity';
                    $thread->updated_at = date('Y-m-d H:i:s');

                    $this->threads->save($thread);

                    $event = new ThreadAutoClosedEvent((int)$thread->id, (int)$category->id, 'inactivity');
                    $this->dispatcher?->dispatch($event);
                    $closedCount++;
                }
            }
        }

        return $closedCount;
    }
}
