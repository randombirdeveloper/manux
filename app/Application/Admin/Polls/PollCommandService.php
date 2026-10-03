<?php

declare(strict_types=1);

namespace App\Application\Admin\Polls;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Application\Contracts\RealtimeStreamProviderInterface;
use App\Domain\Entities\Poll;
use App\Domain\Entities\PollOption;
use App\Domain\Entities\Thread;
use App\Domain\Entities\Vote;
use App\Exceptions\HttpException;
use App\Modules\Engagement\Domain\Repository\VoteRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PollOptionRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PollRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Security\AuditLoggerInterface;
use App\Shared\Application\Outbox\OutboxWriterInterface;
use App\Shared\Application\Transaction\TransactionManagerInterface;

final class PollCommandService
{
    private PollRepositoryInterface $polls;
    private PollOptionRepositoryInterface $options;
    private ?VoteRepositoryInterface $votes;
    private ?ThreadRepositoryInterface $threads;
    private ?TransactionManagerInterface $transactionManager;
    private ?AuditLoggerInterface $auditLogger;
    private ?OutboxWriterInterface $outboxWriter;
    private ?RealtimeStreamProviderInterface $streamProvider;
    private ?PrincipalAuthorizationInterface $authorization;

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
        $this->polls = $polls;
        $this->options = $options;
        $this->votes = $votes ?? (function_exists('app') && app()->has(VoteRepositoryInterface::class) ? app(VoteRepositoryInterface::class) : null);
        $this->threads = $threads ?? (function_exists('app') && app()->has(ThreadRepositoryInterface::class) ? app(ThreadRepositoryInterface::class) : null);
        $this->transactionManager = $transactionManager ?? (function_exists('app') && app()->has(TransactionManagerInterface::class) ? app(TransactionManagerInterface::class) : null);
        $this->auditLogger = $auditLogger ?? (function_exists('app') && app()->has(AuditLoggerInterface::class) ? app(AuditLoggerInterface::class) : null);
        $this->outboxWriter = $outboxWriter ?? (function_exists('app') && app()->has(OutboxWriterInterface::class) ? app(OutboxWriterInterface::class) : null);
        $this->streamProvider = $streamProvider ?? (function_exists('app') && app()->has(RealtimeStreamProviderInterface::class) ? app(RealtimeStreamProviderInterface::class) : null);
        $this->authorization = $authorization ?? (function_exists('app') && app()->has(PrincipalAuthorizationInterface::class) ? app(PrincipalAuthorizationInterface::class) : null);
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

        $validated = $this->validateDraftData($data);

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

        $this->recordAudit('poll.created', $userId, ['poll_id' => $poll->id, 'thread_id' => $threadId]);
        $this->recordOutbox('poll.created', ['poll_id' => $poll->id, 'thread_id' => $threadId, 'user_id' => $userId], $tenantId);
        $this->broadcast($threadId, 'poll_created', ['poll_id' => $poll->id]);

        return $poll;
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
        $hasVotes = $this->pollHasVotes($existingOptions);

        if (isset($data['question'])) {
            $q = trim((string)$data['question']);
            $len = mb_strlen($q, 'UTF-8');
            if ($len < 3 || $len > 255) {
                throw new HttpException(422, (string)__('polls.validation.question_required'));
            }
            $poll->question = $q;
        }

        if (array_key_exists('expires_at', $data)) {
            $poll->expires_at = $this->validateExpiresAt($data['expires_at'] ?? null);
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
            $newOptions = $this->normalizeOptions($data['options']);

            if ($hasVotes) {
                $existingTexts = array_map(static fn($o) => mb_strtolower(trim((string)$o->option_text), 'UTF-8'), $existingOptions);
                $newTexts = array_map(static fn($o) => mb_strtolower(trim((string)$o), 'UTF-8'), $newOptions);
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

        $this->recordAudit('poll.updated', $userId, ['poll_id' => $poll->id, 'thread_id' => $threadId]);
        $this->recordOutbox('poll.updated', ['poll_id' => $poll->id, 'thread_id' => $threadId, 'user_id' => $userId], $tenantId);
        $this->broadcast($threadId, 'poll_updated', ['poll_id' => $poll->id]);

        return $poll;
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

        $this->recordAudit('poll.closed', $userId, ['poll_id' => $poll->id, 'thread_id' => $threadId]);
        $this->recordOutbox('poll.closed', ['poll_id' => $poll->id, 'thread_id' => $threadId, 'user_id' => $userId], $tenantId);
        $this->broadcast($threadId, 'poll_closed', ['poll_id' => $poll->id]);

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
            $poll->expires_at = $this->validateExpiresAt($newExpiresAt);
        }

        $poll->is_closed = false;
        $this->polls->save($poll);

        $this->recordAudit('poll.reopened', $userId, ['poll_id' => $poll->id, 'thread_id' => $threadId]);
        $this->recordOutbox('poll.reopened', ['poll_id' => $poll->id, 'thread_id' => $threadId, 'user_id' => $userId], $tenantId);
        $this->broadcast($threadId, 'poll_reopened', ['poll_id' => $poll->id]);

        return $poll;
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
        $hasVotes = $this->pollHasVotes($options);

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

        $this->recordAudit('poll.deleted', $userId, ['poll_id' => $pollId, 'thread_id' => $threadId]);
        $this->recordOutbox('poll.deleted', ['poll_id' => $pollId, 'thread_id' => $threadId, 'user_id' => $userId], $tenantId);
        $this->broadcast($threadId, 'poll_deleted', ['poll_id' => $pollId]);

        return true;
    }

    public function castVote(int $pollId, int $userId, array $optionIds, ?int $tenantId = null): array
    {
        if ($userId <= 0) {
            throw new HttpException(401, (string)__('polls.validation.guest_cannot_vote'));
        }

        $poll = $this->polls->find($pollId);
        if (!$poll instanceof Poll) {
            throw new HttpException(404, (string)__('errors.not_found'));
        }

        if ($tenantId !== null && $poll->tenant_id !== null && (int)$poll->tenant_id !== $tenantId) {
            throw new HttpException(404, (string)__('errors.not_found'));
        }

        if ($poll->is_closed || (!empty($poll->expires_at) && (strtotime($poll->expires_at) ?: 0) < time())) {
            throw new HttpException(410, (string)__('polls.validation.poll_expired'));
        }

        $cleanOptionIds = array_values(array_unique(array_map('intval', $optionIds)));
        if (empty($cleanOptionIds)) {
            throw new HttpException(422, (string)__('errors.bad_request'));
        }

        $maxChoices = $poll->is_multiple_choice ? max(1, $poll->max_choices) : 1;
        if (count($cleanOptionIds) > $maxChoices) {
            throw new HttpException(422, (string)__('polls.validation.too_many_choices'));
        }

        $allOptions = $this->options->findByPollId($pollId);
        $validOptionMap = [];
        foreach ($allOptions as $o) {
            if ($o instanceof PollOption) {
                $validOptionMap[(int)$o->id] = $o;
            }
        }

        foreach ($cleanOptionIds as $id) {
            if (!isset($validOptionMap[$id])) {
                throw new HttpException(404, (string)__('errors.not_found'));
            }
        }

        $existingVotes = [];
        if ($this->votes !== null) {
            foreach ($validOptionMap as $optId => $opt) {
                $existing = $this->votes->findByUserAndTarget($userId, 'poll_option', $optId);
                if ($existing instanceof Vote) {
                    $existingVotes[] = $existing;
                }
            }
        }

        if (!empty($existingVotes)) {
            if (!$poll->allow_revote) {
                throw new HttpException(409, (string)__('polls.validation.revote_not_allowed'));
            }
        }

        $callback = function () use ($cleanOptionIds, $userId, $validOptionMap, $existingVotes): int {
            if (!empty($existingVotes) && $this->votes !== null) {
                foreach ($existingVotes as $v) {
                    $this->votes->delete($v);
                }
            }

            if ($this->votes !== null) {
                foreach ($cleanOptionIds as $optId) {
                    $voteRecord = new Vote();
                    $voteRecord->user_id = $userId;
                    $voteRecord->votable_type = 'poll_option';
                    $voteRecord->votable_id = $optId;
                    $voteRecord->value = 1;
                    $this->votes->save($voteRecord);
                }
            }

            $totalVotes = 0;
            foreach ($validOptionMap as $optId => $opt) {
                $count = $this->reconcileOptionVotesCount($optId);
                $opt->votes_count = $count;
                $this->options->save($opt);
                $totalVotes += $count;
            }

            return $totalVotes;
        };

        $totalVotes = $this->transactionManager !== null
            ? $this->transactionManager->transactional($callback)
            : $callback();

        $this->recordAudit('poll.voted', $userId, ['poll_id' => $pollId, 'option_ids' => $cleanOptionIds]);
        $this->recordOutbox('poll.voted', ['poll_id' => $pollId, 'user_id' => $userId, 'option_ids' => $cleanOptionIds], $tenantId);
        $this->broadcast((int)$poll->thread_id, 'poll_updated', ['poll_id' => $pollId, 'option_ids' => $cleanOptionIds]);

        return [
            'message' => (string)__('polls.vote_success'),
            'total_votes' => $totalVotes,
        ];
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
            if ($this->authorization->allows($userId, 'thread.manage') || $this->authorization->allows($userId, 'thread.edit_any')) {
                return;
            }
        }

        throw new HttpException(403, (string)__('polls.validation.unauthorized'));
    }

    private function validateDraftData(array $data): array
    {
        $question = trim((string)($data['question'] ?? ''));
        $qLen = mb_strlen($question, 'UTF-8');
        if ($qLen < 3 || $qLen > 255) {
            throw new HttpException(422, (string)__('polls.validation.question_required'));
        }

        $rawOptions = is_array($data['options'] ?? null) ? $data['options'] : [];
        $options = $this->normalizeOptions($rawOptions);

        $optCount = count($options);
        if ($optCount < 2 || $optCount > 10) {
            throw new HttpException(422, (string)__('polls.validation.options_count'));
        }

        $isMultipleChoice = !empty($data['is_multiple_choice']);
        $maxChoices = 1;
        if ($isMultipleChoice) {
            $mc = (int)($data['max_choices'] ?? 1);
            if ($mc < 1 || $mc > $optCount) {
                throw new HttpException(422, (string)__('polls.validation.invalid_max_choices'));
            }
            $maxChoices = $mc;
        }

        $isAnonymous = !empty($data['is_anonymous']);
        $allowRevote = !empty($data['allow_revote']);

        $vis = (string)($data['results_visibility'] ?? 'always');
        if (!in_array($vis, ['always', 'after_vote', 'after_end'], true)) {
            $vis = 'always';
        }

        $expiresAt = $this->validateExpiresAt($data['expires_at'] ?? null);

        return [
            'question' => $question,
            'options' => $options,
            'is_multiple_choice' => $isMultipleChoice,
            'max_choices' => $maxChoices,
            'is_anonymous' => $isAnonymous,
            'results_visibility' => $vis,
            'allow_revote' => $allowRevote,
            'expires_at' => $expiresAt,
        ];
    }

    private function normalizeOptions(array $rawOptions): array
    {
        $normalized = [];
        $seen = [];

        foreach ($rawOptions as $opt) {
            $trimmed = trim((string)$opt);
            if ($trimmed === '') {
                continue;
            }
            $len = mb_strlen($trimmed, 'UTF-8');
            if ($len < 1 || $len > 120) {
                throw new HttpException(422, (string)__('polls.validation.option_length'));
            }
            $lower = mb_strtolower($trimmed, 'UTF-8');
            if (isset($seen[$lower])) {
                throw new HttpException(422, (string)__('polls.validation.duplicate_options'));
            }
            $seen[$lower] = true;
            $normalized[] = $trimmed;
        }

        return $normalized;
    }

    private function validateExpiresAt(mixed $raw): ?string
    {
        if ($raw === null || trim((string)$raw) === '') {
            return null;
        }

        $time = strtotime((string)$raw);
        if ($time === false || $time <= time()) {
            throw new HttpException(422, (string)__('polls.validation.expires_at_future'));
        }

        return gmdate('Y-m-d H:i:s', $time);
    }

    private function pollHasVotes(array $options): bool
    {
        foreach ($options as $opt) {
            if ($opt instanceof PollOption && $opt->votes_count > 0) {
                return true;
            }
        }
        return false;
    }

    private function reconcileOptionVotesCount(int $optionId): int
    {
        if ($this->votes !== null) {
            return $this->votes->sumByTarget('poll_option', $optionId);
        }
        return 0;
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
