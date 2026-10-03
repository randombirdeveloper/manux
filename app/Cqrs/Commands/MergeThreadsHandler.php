<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Cqrs\CommandHandlerInterface;
use App\Cqrs\Outbox\OutboxDispatcher;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\ThreadRedirect;
use App\Domain\Events\ThreadsMergedEvent;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRedirectRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use InvalidArgumentException;

final class MergeThreadsHandler implements CommandHandlerInterface
{
    public function __construct(
        private readonly ThreadRepositoryInterface $threads,
        private readonly PostRepositoryInterface $posts,
        private readonly ?ThreadRedirectRepositoryInterface $redirects = null,
        private readonly ?OutboxDispatcher $outbox = null
    ) {
    }

    public function handle(object $command): Thread
    {
        if (!$command instanceof MergeThreadsCommand) {
            throw new InvalidArgumentException('Expected instance of ' . MergeThreadsCommand::class);
        }

        if ($command->sourceThreadId === $command->targetThreadId) {
            throw new ValidationException(['target_thread_id' => ['Source and target threads must be different']]);
        }

        $sourceThread = $this->threads->find($command->sourceThreadId);
        if (!$sourceThread instanceof Thread) {
            throw new NotFoundException('Source thread not found');
        }

        $targetThread = $this->threads->find($command->targetThreadId);
        if (!$targetThread instanceof Thread) {
            throw new NotFoundException('Target thread not found');
        }

        $sourcePosts = $this->posts->findByThread((int)$sourceThread->id);
        foreach ($sourcePosts as $post) {
            if ($post instanceof Post) {
                $post->thread_id = (int)$targetThread->id;
                $this->posts->save($post);
            }
        }

        $now = date('Y-m-d H:i:s');
        $sourceThread->deleted_at = $now;
        $sourceThread->updated_at = $now;
        $this->threads->save($sourceThread);

        $targetThread->updated_at = $now;
        $this->threads->save($targetThread);

        if ($this->redirects !== null) {
            $redirect = new ThreadRedirect([
                'source_thread_id' => (int)$sourceThread->id,
                'target_thread_id' => (int)$targetThread->id,
                'reason' => 'merge',
                'created_by' => $command->actorUserId,
                'created_at' => $now,
            ]);
            $this->redirects->save($redirect);
        }

        if ($this->outbox !== null) {
            $this->outbox->dispatch(new ThreadsMergedEvent(
                (int)$sourceThread->id,
                (int)$targetThread->id,
                $command->actorUserId
            ));
        }

        return $targetThread;
    }
}
