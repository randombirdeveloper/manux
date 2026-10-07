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
use App\Modules\Forum\Domain\Repository\PollOptionRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PollRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Shared\Application\Transaction\TransactionManagerInterface;

final class CreatePollAction
{
    public function __construct(
        private readonly PollRepositoryInterface $polls,
        private readonly PollOptionRepositoryInterface $options,
        private readonly ?ThreadRepositoryInterface $threads,
        private readonly ?TransactionManagerInterface $transactionManager,
        private readonly ?PrincipalAuthorizationInterface $authorization,
        private readonly PollValidator $validator,
        private readonly PollEventDispatcher $eventDispatcher
    ) {
    }

    public function createPoll(
        string $question,
        int $threadId,
        bool $isMultipleChoice,
        bool $isClosed,
        ?string $expiresAt,
        array $options,
        ?int $tenantId = null,
        int $maxChoices = 1,
        bool $isAnonymous = false,
        string $resultsVisibility = 'always',
        bool $allowRevote = false
    ): Poll {
        $callback = function () use (
            $question,
            $threadId,
            $isMultipleChoice,
            $isClosed,
            $expiresAt,
            $options,
            $tenantId,
            $maxChoices,
            $isAnonymous,
            $resultsVisibility,
            $allowRevote
        ): Poll {
            $poll = new Poll();
            $poll->question = trim($question);
            $poll->thread_id = $threadId;
            $poll->tenant_id = $tenantId;
            $poll->is_multiple_choice = $isMultipleChoice;
            $poll->max_choices = $isMultipleChoice ? max(1, $maxChoices) : 1;
            $poll->is_anonymous = $isAnonymous;
            $poll->results_visibility = in_array($resultsVisibility, ['always', 'after_vote', 'after_end'], true) ? $resultsVisibility : 'always';
            $poll->allow_revote = $allowRevote;
            $poll->is_closed = $isClosed;
            $poll->expires_at = $expiresAt;

            $this->polls->save($poll);

            foreach ($options as $optText) {
                $text = trim((string)$optText);
                if ($text !== '') {
                    $opt = new PollOption();
                    $opt->poll_id = (int)$poll->id;
                    $opt->option_text = $text;
                    $opt->votes_count = 0;
                    $this->options->save($opt);
                }
            }

            return $poll;
        };

        if ($this->transactionManager !== null) {
            return $this->transactionManager->transactional($callback);
        }
        return $callback();
    }

    public function createPollForThread(int $threadId, int $userId, array $data, ?int $tenantId = null): Poll
    {
        $thread = $this->resolveThread($threadId, $tenantId);
        $this->assertCanManage($thread, $userId);

        $existing = $this->polls->findByThreadId($threadId);
        if ($existing instanceof Poll) {
            throw new HttpException(409, (string)__('polls.validation.already_has_poll'));
        }

        $validated = $this->validator->validateDraftData($data);

        $poll = $this->createPoll(
            $validated['question'],
            $threadId,
            $validated['is_multiple_choice'],
            false,
            $validated['expires_at'],
            $validated['options'],
            $tenantId ?? ($thread->tenant_id !== null ? (int)$thread->tenant_id : null),
            $validated['max_choices'],
            $validated['is_anonymous'],
            $validated['results_visibility'],
            $validated['allow_revote']
        );

        $this->eventDispatcher->dispatchCreated((int)$poll->id, $threadId, $userId, $tenantId);

        return $poll;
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
}
