<?php

declare(strict_types=1);

namespace App\Application\Admin\Polls;

use App\Application\Admin\Polls\Actions\CastVoteAction;
use App\Application\Admin\Polls\Actions\CreatePollAction;
use App\Application\Admin\Polls\Actions\DeletePollAction;
use App\Application\Admin\Polls\Actions\TogglePollStateAction;
use App\Application\Admin\Polls\Actions\UpdatePollAction;
use App\Application\Admin\Polls\Support\PollEventDispatcher;
use App\Application\Admin\Polls\Support\PollValidator;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Application\Contracts\RealtimeStreamProviderInterface;
use App\Domain\Entities\Poll;
use App\Modules\Engagement\Domain\Repository\VoteRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PollOptionRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PollRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Security\AuditLoggerInterface;
use App\Shared\Application\Outbox\OutboxWriterInterface;
use App\Shared\Application\Transaction\TransactionManagerInterface;

final class PollCommandService
{
    private CreatePollAction $createPollAction;
    private UpdatePollAction $updatePollAction;
    private DeletePollAction $deletePollAction;
    private TogglePollStateAction $togglePollStateAction;
    private CastVoteAction $castVoteAction;

    public function __construct(
        PollRepositoryInterface $polls,
        PollOptionRepositoryInterface $options,
        ?VoteRepositoryInterface $votes = null,
        ?ThreadRepositoryInterface $threads = null,
        ?TransactionManagerInterface $transactionManager = null,
        ?AuditLoggerInterface $auditLogger = null,
        ?OutboxWriterInterface $outboxWriter = null,
        ?RealtimeStreamProviderInterface $streamProvider = null,
        ?PrincipalAuthorizationInterface $authorization = null
    ) {
        $resolvedVotes = $votes ?? (function_exists('app') && app()->has(VoteRepositoryInterface::class) ? app(VoteRepositoryInterface::class) : null);
        $resolvedThreads = $threads ?? (function_exists('app') && app()->has(ThreadRepositoryInterface::class) ? app(ThreadRepositoryInterface::class) : null);
        $resolvedTx = $transactionManager ?? (function_exists('app') && app()->has(TransactionManagerInterface::class) ? app(TransactionManagerInterface::class) : null);
        $resolvedAudit = $auditLogger ?? (function_exists('app') && app()->has(AuditLoggerInterface::class) ? app(AuditLoggerInterface::class) : null);
        $resolvedOutbox = $outboxWriter ?? (function_exists('app') && app()->has(OutboxWriterInterface::class) ? app(OutboxWriterInterface::class) : null);
        $resolvedStream = $streamProvider ?? (function_exists('app') && app()->has(RealtimeStreamProviderInterface::class) ? app(RealtimeStreamProviderInterface::class) : null);
        $resolvedAuth = $authorization ?? (function_exists('app') && app()->has(PrincipalAuthorizationInterface::class) ? app(PrincipalAuthorizationInterface::class) : null);

        $validator = new PollValidator();
        $eventDispatcher = new PollEventDispatcher($resolvedAudit, $resolvedOutbox, $resolvedStream);

        $this->createPollAction = new CreatePollAction(
            $polls,
            $options,
            $resolvedThreads,
            $resolvedTx,
            $resolvedAuth,
            $validator,
            $eventDispatcher
        );

        $this->updatePollAction = new UpdatePollAction(
            $polls,
            $options,
            $resolvedThreads,
            $resolvedAuth,
            $validator,
            $eventDispatcher
        );

        $this->deletePollAction = new DeletePollAction(
            $polls,
            $options,
            $resolvedVotes,
            $resolvedThreads,
            $resolvedAuth,
            $validator,
            $eventDispatcher
        );

        $this->togglePollStateAction = new TogglePollStateAction(
            $polls,
            $resolvedThreads,
            $resolvedAuth,
            $validator,
            $eventDispatcher
        );

        $this->castVoteAction = new CastVoteAction(
            $polls,
            $options,
            $resolvedVotes,
            $resolvedTx,
            $eventDispatcher
        );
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
        return $this->createPollAction->createPoll(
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
        );
    }

    public function createPollForThread(int $threadId, int $userId, array $data, ?int $tenantId = null): Poll
    {
        return $this->createPollAction->createPollForThread($threadId, $userId, $data, $tenantId);
    }

    public function updatePollForThread(int $threadId, int $userId, array $data, ?int $tenantId = null, bool $isAdminForce = false): Poll
    {
        return $this->updatePollAction->updatePollForThread($threadId, $userId, $data, $tenantId, $isAdminForce);
    }

    public function closePoll(int $threadId, int $userId, ?int $tenantId = null, bool $isAdminForce = false): Poll
    {
        return $this->togglePollStateAction->closePoll($threadId, $userId, $tenantId, $isAdminForce);
    }

    public function reopenPoll(int $threadId, int $userId, ?string $newExpiresAt = null, ?int $tenantId = null, bool $isAdminForce = false): Poll
    {
        return $this->togglePollStateAction->reopenPoll($threadId, $userId, $newExpiresAt, $tenantId, $isAdminForce);
    }

    public function deletePollForThread(int $threadId, int $userId, ?int $tenantId = null, bool $isAdminForce = false): bool
    {
        return $this->deletePollAction->deletePollForThread($threadId, $userId, $tenantId, $isAdminForce);
    }

    public function castVote(int $pollId, int $userId, array $optionIds, ?int $tenantId = null): array
    {
        return $this->castVoteAction->castVote($pollId, $userId, $optionIds, $tenantId);
    }

    public function updatePoll(int $id, array $data): ?Poll
    {
        return $this->updatePollAction->updatePoll($id, $data);
    }

    public function deletePoll(int $id): bool
    {
        return $this->deletePollAction->deletePoll($id);
    }
}
