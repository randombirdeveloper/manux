<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Admin\Polls\PollCommandService;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Application\Contracts\RealtimeStreamProviderInterface;
use App\Domain\Entities\Poll;
use App\Domain\Entities\PollOption;
use App\Domain\Entities\Vote;
use App\Exceptions\HttpException;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\Engagement\Domain\Repository\VoteRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PollOptionRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PollRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;

class PollApiController extends ApiController
{
    private PollRepositoryInterface $polls;
    private PollOptionRepositoryInterface $options;
    private VoteRepositoryInterface $votes;
    private Translator $translator;
    private ?RealtimeStreamProviderInterface $streamProvider;
    private ?PollCommandService $commandService;
    private ?ThreadRepositoryInterface $threads;
    private ?PrincipalAuthorizationInterface $authorization;

    public function __construct(
        ?PollRepositoryInterface $polls = null,
        ?PollOptionRepositoryInterface $options = null,
        ?VoteRepositoryInterface $votes = null,
        ?Translator $translator = null,
        ?RealtimeStreamProviderInterface $streamProvider = null,
        ?PollCommandService $commandService = null,
        ?ThreadRepositoryInterface $threads = null,
        ?PrincipalAuthorizationInterface $authorization = null
    ) {
        parent::__construct();

        $this->polls = $polls ?? (function_exists('app') && app()->has(PollRepositoryInterface::class) ? app(PollRepositoryInterface::class) : new class implements PollRepositoryInterface {
            public function find(int $id): ?Poll { return null; }
            public function findAll(): array { return []; }
            public function findByThreadId(int $threadId): ?Poll { return null; }
            public function findByThreadIdAndTenant(int $threadId, ?int $tenantId): ?Poll { return null; }
            public function findWithTenant(int $id, ?int $tenantId): ?Poll { return null; }
            public function save(Poll $poll): void {}
            public function delete(Poll $poll): void {}
        });

        $this->options = $options ?? (function_exists('app') && app()->has(PollOptionRepositoryInterface::class) ? app(PollOptionRepositoryInterface::class) : new class implements PollOptionRepositoryInterface {
            public function find(int $id): ?PollOption { return null; }
            public function findByPollId(int $pollId): array { return []; }
            public function save(PollOption $option): void {}
            public function delete(PollOption $option): void {}
        });

        $this->votes = $votes ?? (function_exists('app') && app()->has(VoteRepositoryInterface::class) ? app(VoteRepositoryInterface::class) : new class implements VoteRepositoryInterface {
            public function find(int $id): ?Vote { return null; }
            public function findByUserAndTarget(int $userId, string $votableType, int $votableId): ?Vote { return null; }
            public function sumByTarget(string $votableType, int $votableId): int { return 0; }
            public function save(object $vote): void {}
            public function delete(object $vote): void {}
        });

        $this->translator = $translator ?? (function_exists('app') && app()->has(Translator::class) ? app(Translator::class) : new Translator());
        $this->streamProvider = $streamProvider ?? (function_exists('app') && app()->has(RealtimeStreamProviderInterface::class) ? app(RealtimeStreamProviderInterface::class) : null);
        $this->commandService = $commandService;
        $this->threads = $threads ?? (function_exists('app') && app()->has(ThreadRepositoryInterface::class) ? app(ThreadRepositoryInterface::class) : null);
        $this->authorization = $authorization ?? (function_exists('app') && app()->has(PrincipalAuthorizationInterface::class) ? app(PrincipalAuthorizationInterface::class) : null);
    }

    public function show(Psr7Request $request, int|string $id): Psr7Response
    {
        $pollId = (int)$id;
        $poll = $this->polls->find($pollId);
        if (!$poll instanceof Poll) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }

        $userId = $this->currentUserId($request);
        $options = $this->options->findByPollId((int)$poll->id);

        $userVoted = false;
        $selectedOptionIds = [];
        if ($userId > 0) {
            foreach ($options as $opt) {
                if ($opt instanceof PollOption) {
                    $v = $this->votes->findByUserAndTarget($userId, 'poll_option', (int)$opt->id);
                    if ($v !== null) {
                        $userVoted = true;
                        $selectedOptionIds[] = (int)$opt->id;
                    }
                }
            }
        }

        $isExpired = !empty($poll->expires_at) && (strtotime($poll->expires_at) ?: 0) < time();
        $isClosed = (bool)$poll->is_closed;
        $status = $isClosed ? 'closed' : ($isExpired ? 'expired' : 'active');

        $visibility = (string)($poll->results_visibility ?? 'always');
        $hideResults = false;
        $notice = null;

        if ($visibility === 'after_vote' && !$userVoted) {
            $hideResults = true;
            $notice = $this->translator->trans('polls.results.hidden_until_voted');
        } elseif ($visibility === 'after_end' && !$isExpired) {
            $hideResults = true;
            $notice = $this->translator->trans('polls.results.hidden_until_ended');
        }

        $totalVotes = 0;
        foreach ($options as $opt) {
            if ($opt instanceof PollOption) {
                $totalVotes += (int)$opt->votes_count;
            }
        }

        $canManage = false;
        if ($userId > 0 && (int)$poll->thread_id > 0) {
            if ($this->threads !== null) {
                $thread = $this->threads->find((int)$poll->thread_id);
                if ($thread instanceof \App\Domain\Entities\Thread) {
                    if ((int)$thread->user_id === $userId) {
                        $canManage = true;
                    } elseif ($this->authorization !== null) {
                        $canManage = $this->authorization->allows($userId, 'thread.manage') || $this->authorization->allows($userId, 'thread.edit_any');
                    }
                }
            }
        }

        return $this->jsonResponse([
            'poll' => [
                'id' => $poll->id,
                'thread_id' => $poll->thread_id,
                'question' => $poll->question,
                'is_multiple_choice' => (bool)$poll->is_multiple_choice,
                'max_choices' => (int)($poll->max_choices ?? 1),
                'is_anonymous' => (bool)$poll->is_anonymous,
                'is_closed' => $isClosed,
                'allow_revote' => (bool)$poll->allow_revote,
                'expires_at' => $poll->expires_at,
                'results_visibility' => $visibility,
                'status' => $status,
                'notice' => $notice,
                'total_votes' => $totalVotes,
                'has_voted' => $userVoted,
                'selected_option_ids' => $selectedOptionIds,
                'can_manage' => $canManage,
            ],
            'options' => array_map(function (mixed $o) use ($hideResults, $totalVotes): array {
                assert($o instanceof PollOption);
                $votesCount = (int)$o->votes_count;
                $pct = $totalVotes > 0 ? round(($votesCount / $totalVotes) * 100, 1) : 0.0;
                return [
                    'id' => $o->id,
                    'option_text' => $o->option_text,
                    'votes_count' => $hideResults ? null : $votesCount,
                    'percentage' => $hideResults ? null : $pct,
                ];
            }, $options),
        ]);
    }

    public function showForThread(Psr7Request $request, int|string $threadId): Psr7Response
    {
        $poll = $this->polls->findByThreadId((int)$threadId);
        if (!$poll instanceof Poll) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }
        return $this->show($request, (int)$poll->id);
    }

    public function vote(Psr7Request $request, int|string $id): Psr7Response
    {
        $pollId = (int)$id;
        $body = json_decode((string)$request->getBody(), true);
        if (!is_array($body)) {
            $parsed = $request->getParsedBody();
            $body = is_array($parsed) ? $parsed : [];
        }

        $userId = $this->authenticatedUserId($request);

        $poll = $this->polls->find($pollId);
        if (!$poll instanceof Poll) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }

        if ($poll->is_closed || (!empty($poll->expires_at) && (strtotime($poll->expires_at) ?: 0) < time())) {
            return $this->jsonError($this->translator->trans('polls.validation.poll_expired'), 422);
        }

        $optionIds = isset($body['option_ids']) && is_array($body['option_ids'])
            ? array_values(array_unique(array_map('intval', $body['option_ids'])))
            : (isset($body['option_id']) ? [(int)$body['option_id']] : []);

        if (empty($optionIds)) {
            return $this->jsonError($this->translator->trans('errors.bad_request'), 422);
        }

        $maxChoices = $poll->is_multiple_choice ? max(1, $poll->max_choices) : 1;
        if (count($optionIds) > $maxChoices) {
            return $this->jsonError($this->translator->trans('polls.validation.too_many_choices'), 422);
        }

        $allPollOptions = $this->options->findByPollId($pollId);
        $validOptionMap = [];
        foreach ($allPollOptions as $optItem) {
            if ($optItem instanceof PollOption) {
                $validOptionMap[(int)$optItem->id] = $optItem;
            }
        }

        foreach ($optionIds as $optId) {
            if (!isset($validOptionMap[$optId])) {
                return $this->jsonError($this->translator->trans('errors.not_found'), 404);
            }
        }

        $existingVotes = [];
        foreach ($validOptionMap as $optId => $optItem) {
            $existingVote = $this->votes->findByUserAndTarget($userId, 'poll_option', $optId);
            if ($existingVote instanceof Vote) {
                $existingVotes[] = ['vote' => $existingVote, 'option' => $optItem];
            }
        }

        if (!empty($existingVotes)) {
            if (!$poll->allow_revote) {
                return $this->jsonError($this->translator->trans('polls.validation.revote_not_allowed'), 400);
            }
            foreach ($existingVotes as $item) {
                $this->votes->delete($item['vote']);
                if ($item['option']->votes_count > 0) {
                    $item['option']->votes_count--;
                    $this->options->save($item['option']);
                }
            }
        }

        $totalVotes = 0;
        foreach ($optionIds as $optId) {
            $option = $validOptionMap[$optId];
            $voteRecord = new Vote();
            $voteRecord->user_id = $userId;
            $voteRecord->votable_type = 'poll_option';
            $voteRecord->votable_id = (int)$option->id;
            $voteRecord->value = 1;
            $this->votes->save($voteRecord);

            $option->votes_count++;
            $this->options->save($option);
        }

        foreach ($validOptionMap as $optItem) {
            $totalVotes += (int)$optItem->votes_count;
        }

        if ($this->streamProvider !== null && (int)$poll->thread_id > 0) {
            $channel = "thread_{$poll->thread_id}";
            $this->streamProvider->broadcastEvent($channel, 'poll_updated', [
                'poll_id' => $pollId,
                'option_ids' => $optionIds,
            ]);
        }

        return $this->jsonResponse([
            'message' => $this->translator->trans('messages.vote_recorded'),
            'total_votes' => $totalVotes,
        ]);
    }

    public function results(Psr7Request $request, int|string $id): Psr7Response
    {
        return $this->show($request, $id);
    }

    public function createForThread(Psr7Request $request, int|string $threadId): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        if (empty($body)) {
            $raw = json_decode((string)$request->getBody(), true);
            $body = is_array($raw) ? $raw : [];
        }

        $tenantAttr = $request->getAttribute('tenant_id');
        $tenantId = is_numeric($tenantAttr) ? (int)$tenantAttr : null;

        try {
            $poll = $this->getCommandService()->createPollForThread((int)$threadId, $userId, $body, $tenantId);
            return $this->jsonResponse([
                'message' => $this->translator->trans('polls.poll_created_success'),
                'poll' => [
                    'id' => $poll->id,
                    'thread_id' => $poll->thread_id,
                    'question' => $poll->question,
                ],
                'poll_id' => $poll->id,
            ], 201);
        } catch (HttpException $e) {
            return $this->jsonError($e->getMessage(), $e->getStatusCode());
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 500);
        }
    }

    public function updateForThread(Psr7Request $request, int|string $threadId): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        if (empty($body)) {
            $raw = json_decode((string)$request->getBody(), true);
            $body = is_array($raw) ? $raw : [];
        }

        $tenantAttr = $request->getAttribute('tenant_id');
        $tenantId = is_numeric($tenantAttr) ? (int)$tenantAttr : null;

        try {
            $poll = $this->getCommandService()->updatePollForThread((int)$threadId, $userId, $body, $tenantId);
            return $this->jsonResponse([
                'message' => $this->translator->trans('polls.poll_updated_success'),
                'poll' => [
                    'id' => $poll->id,
                    'thread_id' => $poll->thread_id,
                    'question' => $poll->question,
                ],
            ]);
        } catch (HttpException $e) {
            return $this->jsonError($e->getMessage(), $e->getStatusCode());
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 500);
        }
    }

    public function closeForThread(Psr7Request $request, int|string $threadId): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantAttr = $request->getAttribute('tenant_id');
        $tenantId = is_numeric($tenantAttr) ? (int)$tenantAttr : null;

        try {
            $poll = $this->getCommandService()->closePoll((int)$threadId, $userId, $tenantId);
            return $this->jsonResponse([
                'message' => $this->translator->trans('polls.poll_closed_success'),
                'poll' => [
                    'id' => $poll->id,
                    'thread_id' => $poll->thread_id,
                    'is_closed' => true,
                ],
            ]);
        } catch (HttpException $e) {
            return $this->jsonError($e->getMessage(), $e->getStatusCode());
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 500);
        }
    }

    public function reopenForThread(Psr7Request $request, int|string $threadId): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        if (empty($body)) {
            $raw = json_decode((string)$request->getBody(), true);
            $body = is_array($raw) ? $raw : [];
        }

        $newExpiresAt = isset($body['expires_at']) ? (string)$body['expires_at'] : null;
        $tenantAttr = $request->getAttribute('tenant_id');
        $tenantId = is_numeric($tenantAttr) ? (int)$tenantAttr : null;

        try {
            $poll = $this->getCommandService()->reopenPoll((int)$threadId, $userId, $newExpiresAt, $tenantId);
            return $this->jsonResponse([
                'message' => $this->translator->trans('polls.poll_reopened_success'),
                'poll' => [
                    'id' => $poll->id,
                    'thread_id' => $poll->thread_id,
                    'is_closed' => false,
                    'expires_at' => $poll->expires_at,
                ],
            ]);
        } catch (HttpException $e) {
            return $this->jsonError($e->getMessage(), $e->getStatusCode());
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 500);
        }
    }

    public function deleteForThread(Psr7Request $request, int|string $threadId): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantAttr = $request->getAttribute('tenant_id');
        $tenantId = is_numeric($tenantAttr) ? (int)$tenantAttr : null;

        try {
            $this->getCommandService()->deletePollForThread((int)$threadId, $userId, $tenantId);
            return $this->jsonResponse([
                'message' => $this->translator->trans('polls.poll_deleted_success'),
            ]);
        } catch (HttpException $e) {
            return $this->jsonError($e->getMessage(), $e->getStatusCode());
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 500);
        }
    }

    private function getCommandService(): PollCommandService
    {
        if ($this->commandService !== null) {
            return $this->commandService;
        }

        if (function_exists('app') && app()->has(PollCommandService::class)) {
            return app(PollCommandService::class);
        }

        return new PollCommandService(
            polls: $this->polls,
            options: $this->options,
            votes: $this->votes,
            threads: $this->threads,
            streamProvider: $this->streamProvider,
            authorization: $this->authorization
        );
    }
}
