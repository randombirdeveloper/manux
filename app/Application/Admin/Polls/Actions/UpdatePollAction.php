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

final class UpdatePollAction
{
    public function __construct(
        private readonly PollRepositoryInterface $polls,
        private readonly PollOptionRepositoryInterface $options,
        private readonly ?ThreadRepositoryInterface $threads,
        private readonly ?PrincipalAuthorizationInterface $authorization,
        private readonly PollValidator $validator,
        private readonly PollEventDispatcher $eventDispatcher
    ) {
    }

    public function updatePollForThread(int $threadId, int $userId, array $data, ?int $tenantId = null, bool $isAdminForce = false): Poll
    {
        $thread = $this->resolveThread($threadId, $tenantId);
        if (!$isAdminForce) {
            $this->assertCanManage($thread, $userId);
        }

        $poll = $this->polls->findByThreadId($threadId);
        if (!$poll instanceof Poll) {
            throw new HttpException(404, (string)__('errors.not_found'));
        }

        $existingOptions = $this->options->findByPollId((int)$poll->id);
        $hasVotes = $this->validator->pollHasVotes($existingOptions);

        if (isset($data['question'])) {
            $q = trim((string)$data['question']);
            $len = mb_strlen($q, 'UTF-8');
            if ($len < 3 || $len > 255) {
                throw new HttpException(422, (string)__('polls.validation.question_required'));
            }
            $poll->question = $q;
        }

        if (array_key_exists('expires_at', $data)) {
            $poll->expires_at = $this->validator->validateExpiresAt($data['expires_at'] ?? null);
        }

        if (isset($data['results_visibility'])) {
            $vis = (string)$data['results_visibility'];
            if (in_array($vis, ['always', 'after_vote', 'after_end'], true)) {
                $poll->results_visibility = $vis;
            }
        }

        if (array_key_exists('is_anonymous', $data)) {
            $poll->is_anonymous = !empty($data['is_anonymous']);
        }

        if (array_key_exists('allow_revote', $data)) {
            $poll->allow_revote = !empty($data['allow_revote']);
        }

        if (isset($data['options']) && is_array($data['options'])) {
            $newOptions = $this->validator->normalizeOptions($data['options']);

            if ($hasVotes) {
                $existingTexts = array_map(static fn ($o) => mb_strtolower(trim((string)$o->option_text), 'UTF-8'), $existingOptions);
                $newTexts = array_map(static fn ($o) => mb_strtolower(trim((string)$o), 'UTF-8'), $newOptions);
                if ($existingTexts !== $newTexts) {
                    throw new HttpException(409, (string)__('polls.validation.cannot_edit_options_with_votes'));
                }
            } else {
                foreach ($existingOptions as $opt) {
                    if ($opt instanceof PollOption) {
                        $this->options->delete($opt);
                    }
                }
                foreach ($newOptions as $optText) {
                    $opt = new PollOption();
                    $opt->poll_id = (int)$poll->id;
                    $opt->option_text = $optText;
                    $opt->votes_count = 0;
                    $this->options->save($opt);
                }
                $existingOptions = $this->options->findByPollId((int)$poll->id);
            }
        }

        if (array_key_exists('is_multiple_choice', $data)) {
            $poll->is_multiple_choice = !empty($data['is_multiple_choice']);
        }

        if ($poll->is_multiple_choice) {
            $optCount = max(1, count($existingOptions));
            $maxC = isset($data['max_choices']) ? (int)$data['max_choices'] : $poll->max_choices;
            if ($maxC < 1 || $maxC > $optCount) {
                throw new HttpException(422, (string)__('polls.validation.invalid_max_choices'));
            }
            $poll->max_choices = $maxC;
        } else {
            $poll->max_choices = 1;
        }

        $this->polls->save($poll);

        $this->eventDispatcher->dispatchUpdated((int)$poll->id, $threadId, $userId, $tenantId);

        return $poll;
    }

    public function updatePoll(int $id, array $data): ?Poll
    {
        $poll = $this->polls->find($id);
        if (!$poll instanceof Poll) {
            return null;
        }

        if (!empty($data['question'])) {
            $poll->question = trim((string)$data['question']);
        }
        if (array_key_exists('is_multiple_choice', $data)) {
            $poll->is_multiple_choice = !empty($data['is_multiple_choice']);
        }
        if (array_key_exists('max_choices', $data)) {
            $poll->max_choices = max(1, (int)$data['max_choices']);
        }
        if (array_key_exists('is_anonymous', $data)) {
            $poll->is_anonymous = !empty($data['is_anonymous']);
        }
        if (array_key_exists('results_visibility', $data)) {
            $vis = (string)$data['results_visibility'];
            if (in_array($vis, ['always', 'after_vote', 'after_end'], true)) {
                $poll->results_visibility = $vis;
            }
        }
        if (array_key_exists('allow_revote', $data)) {
            $poll->allow_revote = !empty($data['allow_revote']);
        }
        if (array_key_exists('is_closed', $data)) {
            $poll->is_closed = !empty($data['is_closed']);
        }
        if (array_key_exists('expires_at', $data)) {
            $poll->expires_at = !empty($data['expires_at']) ? (string)$data['expires_at'] : null;
        }

        $this->polls->save($poll);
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
