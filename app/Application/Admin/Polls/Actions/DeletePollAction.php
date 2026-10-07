<?php

declare(strict_types=1);

namespace App\Application\Admin\Polls\Actions;

use App\Application\Admin\Polls\Support\PollEventDispatcher;
use App\Application\Admin\Polls\Support\PollValidator;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Domain\Entities\Poll;
use App\Domain\Entities\PollOption;
use App\Domain\Entities\Thread;
use App\Exceptions\HttpException;
use App\Modules\Engagement\Domain\Repository\VoteRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PollOptionRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PollRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;

final class DeletePollAction
{
    public function __construct(
        private readonly PollRepositoryInterface $polls,
        private readonly PollOptionRepositoryInterface $options,
        private readonly ?VoteRepositoryInterface $votes,
        private readonly ?ThreadRepositoryInterface $threads,
        private readonly ?PrincipalAuthorizationInterface $authorization,
        private readonly PollValidator $validator,
        private readonly PollEventDispatcher $eventDispatcher
    ) {
    }

    public function deletePollForThread(int $threadId, int $userId, ?int $tenantId = null, bool $isAdminForce = false): bool
    {
        $thread = $this->resolveThread($threadId, $tenantId);
        if (!$isAdminForce) {
            $this->assertCanManage($thread, $userId);
        }

        $poll = $this->polls->findByThreadId($threadId);
        if (!$poll instanceof Poll) {
            throw new HttpException(404, (string)__('errors.not_found'));
        }

        $options = $this->options->findByPollId((int)$poll->id);
        $hasVotes = $this->validator->pollHasVotes($options);

        if ($hasVotes && !$isAdminForce) {
            throw new HttpException(409, (string)__('polls.validation.cannot_delete_with_votes'));
        }

        $pollId = (int)$poll->id;

        foreach ($options as $opt) {
            if ($opt instanceof PollOption) {
                if ($this->votes !== null) {
                    $optVotes = $this->getVotesForOption((int)$opt->id);
                    foreach ($optVotes as $v) {
                        $this->votes->delete($v);
                    }
                }
                $this->options->delete($opt);
            }
        }

        $this->polls->delete($poll);

        $this->eventDispatcher->dispatchDeleted($pollId, $threadId, $userId, $tenantId);

        return true;
    }

    public function deletePoll(int $id): bool
    {
        $poll = $this->polls->find($id);
        if (!$poll instanceof Poll) {
            return false;
        }

        $options = $this->options->findByPollId((int)$poll->id);
        foreach ($options as $opt) {
            if ($opt instanceof PollOption) {
                if ($this->votes !== null) {
                    $optVotes = $this->getVotesForOption((int)$opt->id);
                    foreach ($optVotes as $v) {
                        $this->votes->delete($v);
                    }
                }
                $this->options->delete($opt);
            }
        }

        $this->polls->delete($poll);
        return true;
    }

    private function resolveThread(int $threadId, ?int $tenantId): Thread
    {
        if ($this->threads === null) {
            throw new HttpException(404, (string)__('errors.not_found'));
        }

        $thread = $this->threads->find($threadId);
        if (!$thread instanceof Thread) {
            throw new HttpException(404, (string)__('errors.not_found'));
        }

        if ($tenantId !== null && $thread->tenant_id !== null && (int)$thread->tenant_id !== $tenantId) {
            throw new HttpException(404, (string)__('errors.not_found'));
        }

        return $thread;
    }

    private function assertCanManage(Thread $thread, int $userId): void
    {
        if ($userId <= 0) {
            throw new HttpException(401, (string)__('polls.validation.unauthorized'));
        }

        if ((int)$thread->user_id === $userId) {
            return;
        }

        if ($this->authorization !== null) {
            if ($this->authorization->allows($userId, \App\Domain\Enums\SystemCapability::THREAD_MANAGE) || $this->authorization->allows($userId, \App\Domain\Enums\SystemCapability::THREAD_EDIT_ANY)) {
                return;
            }
        }

        throw new HttpException(403, (string)__('polls.validation.unauthorized'));
    }

    private function getVotesForOption(int $optionId): array
    {
        if ($this->votes === null) {
            return [];
        }
        if (method_exists($this->votes, 'findByTarget')) {
            return $this->votes->findByTarget('poll_option', $optionId);
        }
        if (method_exists($this->votes, 'findBy')) {
            return $this->votes->findBy([
                'votable_type' => 'poll_option',
                'votable_id' => $optionId,
            ]);
        }
        return [];
    }
}
