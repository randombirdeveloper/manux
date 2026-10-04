<?php

declare(strict_types=1);

namespace App\Application\Admin\Polls\Support;

use App\Application\Contracts\RealtimeStreamProviderInterface;
use App\Security\AuditLoggerInterface;
use App\Shared\Application\Outbox\OutboxWriterInterface;

final class PollEventDispatcher
{
    public function __construct(
        private readonly ?AuditLoggerInterface $auditLogger = null,
        private readonly ?OutboxWriterInterface $outboxWriter = null,
        private readonly ?RealtimeStreamProviderInterface $streamProvider = null
    ) {
    }

    public function dispatchCreated(int $pollId, int $threadId, int $userId, ?int $tenantId): void
    {
        $this->recordAudit('poll.created', $userId, ['poll_id' => $pollId, 'thread_id' => $threadId]);
        $this->recordOutbox('poll.created', ['poll_id' => $pollId, 'thread_id' => $threadId, 'user_id' => $userId], $tenantId);
        $this->broadcast($threadId, 'poll_created', ['poll_id' => $pollId]);
    }

    public function dispatchUpdated(int $pollId, int $threadId, int $userId, ?int $tenantId): void
    {
        $this->recordAudit('poll.updated', $userId, ['poll_id' => $pollId, 'thread_id' => $threadId]);
        $this->recordOutbox('poll.updated', ['poll_id' => $pollId, 'thread_id' => $threadId, 'user_id' => $userId], $tenantId);
        $this->broadcast($threadId, 'poll_updated', ['poll_id' => $pollId]);
    }

    public function dispatchClosed(int $pollId, int $threadId, int $userId, ?int $tenantId): void
    {
        $this->recordAudit('poll.closed', $userId, ['poll_id' => $pollId, 'thread_id' => $threadId]);
        $this->recordOutbox('poll.closed', ['poll_id' => $pollId, 'thread_id' => $threadId, 'user_id' => $userId], $tenantId);
        $this->broadcast($threadId, 'poll_closed', ['poll_id' => $pollId]);
    }

    public function dispatchReopened(int $pollId, int $threadId, int $userId, ?int $tenantId): void
    {
        $this->recordAudit('poll.reopened', $userId, ['poll_id' => $pollId, 'thread_id' => $threadId]);
        $this->recordOutbox('poll.reopened', ['poll_id' => $pollId, 'thread_id' => $threadId, 'user_id' => $userId], $tenantId);
        $this->broadcast($threadId, 'poll_reopened', ['poll_id' => $pollId]);
    }

    public function dispatchDeleted(int $pollId, int $threadId, int $userId, ?int $tenantId): void
    {
        $this->recordAudit('poll.deleted', $userId, ['poll_id' => $pollId, 'thread_id' => $threadId]);
        $this->recordOutbox('poll.deleted', ['poll_id' => $pollId, 'thread_id' => $threadId, 'user_id' => $userId], $tenantId);
        $this->broadcast($threadId, 'poll_deleted', ['poll_id' => $pollId]);
    }

    public function dispatchVoted(int $pollId, int $threadId, int $userId, array $optionIds, ?int $tenantId): void
    {
        $this->recordAudit('poll.voted', $userId, ['poll_id' => $pollId, 'option_ids' => $optionIds]);
        $this->recordOutbox('poll.voted', ['poll_id' => $pollId, 'user_id' => $userId, 'option_ids' => $optionIds], $tenantId);
        $this->broadcast($threadId, 'poll_updated', ['poll_id' => $pollId, 'option_ids' => $optionIds]);
    }

    private function recordAudit(string $action, int $userId, array $details): void
    {
        if ($this->auditLogger !== null) {
            try {
                $this->auditLogger->log($action, $userId > 0 ? $userId : null, $details);
            } catch (\Throwable $e) {
                error_log($e->getMessage());
            }
        }
    }

    private function recordOutbox(string $eventType, array $payload, ?int $tenantId): void
    {
        if ($this->outboxWriter !== null) {
            try {
                $this->outboxWriter->write($eventType, $payload, $tenantId);
            } catch (\Throwable $e) {
                error_log($e->getMessage());
            }
        }
    }

    private function broadcast(int $threadId, string $event, array $payload): void
    {
        if ($this->streamProvider !== null && $threadId > 0) {
            try {
                $this->streamProvider->broadcastEvent("thread_{$threadId}", $event, $payload);
            } catch (\Throwable $e) {
                error_log($e->getMessage());
            }
        }
    }
}
