<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Application\Contracts\EntityStoreInterface;
use App\Cqrs\CommandHandlerInterface;
use App\Cqrs\Outbox\OutboxDispatcher;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Domain\Events\SolutionAcceptedEvent;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\I18n\Translator;

final class AcceptSolutionHandler implements CommandHandlerInterface
{
    public function __construct(
        private readonly EntityStoreInterface $entities,
        private readonly OutboxDispatcher $outbox,
        private readonly Translator $translator,
        private readonly int $rewardPoints = 15
    ) {
    }

    public function handle(object $command): Post
    {
        assert($command instanceof AcceptSolutionCommand);
        $thread = $this->entities->find(Thread::class, $command->thread_id);
        $post = $this->entities->find(Post::class, $command->post_id);

        if (!$thread instanceof Thread || !$post instanceof Post || $post->thread_id !== $command->thread_id) {
            throw new NotFoundException($this->translator->trans('messages.post_not_found'));
        }
        if ($thread->user_id !== $command->user_id && !$command->is_moderator) {
            throw new ForbiddenException($this->translator->trans('errors.forbidden'));
        }

        foreach ($this->entities->findBy(Post::class, ['thread_id' => $command->thread_id]) as $candidate) {
            if ($candidate instanceof Post && $candidate->is_solution && $candidate->id !== $post->id) {
                $candidate->is_solution = false;
                $candidate->updated_at = date('Y-m-d H:i:s');
                $this->entities->persist($candidate);
            }
        }

        $wasSolution = $post->is_solution;
        $post->is_solution = true;
        $post->updated_at = date('Y-m-d H:i:s');
        $this->entities->save($post);

        if (!$wasSolution) {
            $author = $this->entities->find(User::class, $post->user_id);
            if ($author instanceof User) {
                $author->reputation += $this->rewardPoints;
                $author->updated_at = date('Y-m-d H:i:s');
                $this->entities->save($author);
            }

            $selector = $this->entities->find(User::class, $command->user_id);
            if ($selector instanceof User && $selector->id !== $post->user_id) {
                $selector->reputation += 2;
                $selector->updated_at = date('Y-m-d H:i:s');
                $this->entities->save($selector);
            }
        }

        $this->outbox->dispatch(new SolutionAcceptedEvent($command->thread_id, $command->post_id, $command->user_id, $post->user_id));
        return $post;
    }
}
