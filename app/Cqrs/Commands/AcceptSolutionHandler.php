<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Cqrs\CommandHandlerInterface;
use App\Cqrs\Outbox\OutboxDispatcher;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Domain\Events\SolutionAcceptedEvent;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\I18n\Translator;
use App\Domain\Entities\Category;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;

final class AcceptSolutionHandler implements CommandHandlerInterface
{
    public function __construct(
        private readonly PostRepositoryInterface $posts,
        private readonly ThreadRepositoryInterface $threads,
        private readonly UserRepositoryInterface $users,
        private readonly OutboxDispatcher $outbox,
        private readonly Translator $translator,
        private readonly int $rewardPoints = 15,
        private readonly ?CategoryRepositoryInterface $categories = null
    ) {
    }

    public function handle(object $command): Post
    {
        if (!$command instanceof AcceptSolutionCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . AcceptSolutionCommand::class);
        }
        $thread = $this->threads->find((int)$command->thread_id);
        $post = $this->posts->find((int)$command->post_id);

        if (!$thread instanceof Thread || !$post instanceof Post || $post->thread_id !== $command->thread_id) {
            throw new NotFoundException($this->translator->trans('messages.post_not_found'));
        }
        if ($thread->user_id !== $command->user_id && !$command->is_moderator) {
            throw new ForbiddenException($this->translator->trans('errors.forbidden'));
        }

        if ($this->categories !== null && !empty($thread->category_id)) {
            $category = $this->categories->find((int)$thread->category_id);
            if ($category instanceof Category && !$category->is_qa_mode) {
                throw new ForbiddenException($this->translator->trans('errors.forbidden'));
            }
        }

        $threadHadSolution = false;
        foreach ($this->posts->findBy(['thread_id' => $command->thread_id]) as $candidate) {
            if ($candidate instanceof Post && $candidate->is_solution) {
                $threadHadSolution = true;
                if ($candidate->id !== $post->id) {
                    $candidate->is_solution = false;
                    $candidate->updated_at = date('Y-m-d H:i:s');
                    $this->posts->save($candidate);
                    $oldAuthor = $this->users->find((int)$candidate->user_id);
                    if ($oldAuthor instanceof User) {
                        $oldAuthor->reputation = max(0, $oldAuthor->reputation - $this->rewardPoints);
                        $oldAuthor->updated_at = date('Y-m-d H:i:s');
                        $this->users->save($oldAuthor);
                    }
                }
            }
        }

        $wasSolution = (bool)$post->is_solution;
        $post->is_solution = true;
        $post->updated_at = date('Y-m-d H:i:s');
        $this->posts->save($post);

        if (!$wasSolution) {
            $author = $this->users->find((int)$post->user_id);
            if ($author instanceof User) {
                $author->reputation += $this->rewardPoints;
                $author->updated_at = date('Y-m-d H:i:s');
                $this->users->save($author);
            }

            if (!$threadHadSolution) {
                $selector = $this->users->find((int)$command->user_id);
                if ($selector instanceof User && $selector->id !== $post->user_id) {
                    $selector->reputation += 2;
                    $selector->updated_at = date('Y-m-d H:i:s');
                    $this->users->save($selector);
                }
            }
        }

        $this->outbox->dispatch(new SolutionAcceptedEvent(
            (int)$thread->id,
            (int)$post->id,
            (int)$command->user_id,
            (int)$post->user_id
        ));

        return $post;
    }
}
