<?php

declare(strict_types=1);

namespace App\Application\Admin\Polls\Actions;

use App\Application\Admin\Polls\Support\PollEventDispatcher;
use App\Application\Admin\Polls\Support\PollValidator;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Domain\Entities\Poll;
use App\Domain\Entities\Thread;
use App\Exceptions\HttpException;
use App\Modules\Forum\Domain\Repository\PollRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;

final class TogglePollStateAction
{
    public function __construct(
        private readonly PollRepositoryInterface $polls,
        private readonly ?ThreadRepositoryInterface $threads,
        private readonly ?PrincipalAuthorizationInterface $authorization,
        private readonly PollValidator $validator,
        private readonly PollEventDispatcher $eventDispatcher
    ) {
    }

    public function closePoll(int $threadId, int $userId, ?int $tenantId = null, bool $isAdminForce = false): Poll
    {
        $thread = $this->resolveThread($threadId, $tenantId);
        if (!$isAdminForce) {
            $this->assertCanManage($thread, $userId);
        }

        $poll = $this->polls->findByThreadId($threadId);
        if (!$poll instanceof Poll) {
            throw new HttpException(404, (string)__('errors.not_found'));
        }

        $poll->is_closed = true;
        $this->polls->save($poll);

        $this->eventDispatcher->dispatchClosed((int)$poll->id, $threadId, $userId, $tenantId);

        return $poll;
    }

    public function reopenPoll(int $threadId, int $userId, ?string $newExpiresAt = null, ?int $tenantId = null, bool $isAdminForce = false): Poll
    {
        $thread = $this->resolveThread($threadId, $tenantId);
        if (!$isAdminForce) {
            $this->assertCanManage($thread, $userId);
        }

        $poll = $this->polls->findByThreadId($threadId);
        if (!$poll instanceof Poll) {
            throw new HttpException(404, (string)__('errors.not_found'));
        }

        if (!empty($poll->expires_at) && (strtotime($poll->expires_at) ?: 0) < time()) {
            if ($newExpiresAt === null || trim($newExpiresAt) === '') {
                throw new HttpException(422, (string)__('polls.validation.reopen_requires_future_date'));
            }
            $poll->expires_at = $this->validator->validateExpiresAt($newExpiresAt);
        }

        $poll->is_closed = false;
        $this->polls->save($poll);

        $this->eventDispatcher->dispatchReopened((int)$poll->id, $threadId, $userId, $tenantId);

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
