<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Cqrs\CommandHandlerInterface;
use App\Cqrs\Outbox\OutboxDispatcher;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Events\ThreadSplitEvent;
use App\Domain\ValueObjects\Slug;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use InvalidArgumentException;

final class SplitThreadHandler implements CommandHandlerInterface
{
    public function __construct(
        private readonly ThreadRepositoryInterface $threads,
        private readonly PostRepositoryInterface $posts,
        private readonly ?OutboxDispatcher $outbox = null
    ) {
    }

    public function handle(object $command): Thread
    {
        if (!$command instanceof SplitThreadCommand) {
            throw new InvalidArgumentException('Expected instance of ' . SplitThreadCommand::class);
        }

        if (empty($command->postIds)) {
            throw new ValidationException(['post_ids' => ['No posts selected for split']]);
        }

        $sourceThread = $this->threads->find($command->sourceThreadId);
        if (!$sourceThread instanceof Thread) {
            throw new NotFoundException('Source thread not found');
        }

        $allPosts = $this->posts->findByThread((int)$sourceThread->id);
        $totalCount = count($allPosts);

        if ($totalCount <= count($command->postIds)) {
            throw new ValidationException(['post_ids' => ['Cannot split all posts from source thread']]);
        }

        $firstMovedPost = null;
        $now = date('Y-m-d H:i:s');
        $slug = Slug::slugify($command->newTitle);
        if ($slug === '') {
            $slug = 'thread-' . bin2hex(random_bytes(4));
        }

        $newThread = new Thread();
        $newThread->category_id = $command->newCategoryId;
        $newThread->title = sanitize($command->newTitle);
        $newThread->slug = $slug;
        $newThread->user_id = $command->actorUserId;
        $newThread->created_at = $now;
        $newThread->updated_at = $now;

        $this->threads->save($newThread);

        foreach ($allPosts as $post) {
            if ($post instanceof Post && in_array((int)$post->id, $command->postIds, true)) {
                if ($firstMovedPost === null) {
                    $firstMovedPost = $post;
                    $newThread->user_id = (int)$post->user_id;
                    $newThread->content = (string)$post->content;
                    $this->threads->save($newThread);
                }
                $post->thread_id = (int)$newThread->id;
                $this->posts->save($post);
            }
        }

        $sourceThread->updated_at = $now;
        $this->threads->save($sourceThread);

        if ($this->outbox !== null) {
            $this->outbox->dispatch(new ThreadSplitEvent(
                (int)$sourceThread->id,
                (int)$newThread->id,
                $command->postIds,
                $command->actorUserId
            ));
        }

        return $newThread;
    }
}
