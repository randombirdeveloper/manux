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
use App\Http\Controllers\Api\V1\Actions\VotePollApiAction;
use App\Http\Controllers\Api\V1\Presenters\PollApiPresenter;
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
    private PollApiPresenter $presenter;
    private VotePollApiAction $voteAction;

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

        $this->presenter = new PollApiPresenter(
            $this->options,
            $this->votes,
            $this->translator,
            $this->threads,
            $this->authorization
        );

        $this->voteAction = new VotePollApiAction(
            $this->polls,
            $this->options,
            $this->votes,
            $this->translator,
            $this->streamProvider
        );
    }

    public function show(Psr7Request $request, int|string $id): Psr7Response
    {
        $poll = $this->polls->find((int)$id);
        if (!$poll instanceof Poll) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }

        $userId = $this->currentUserId($request);
        return $this->jsonResponse($this->presenter->present($poll, $userId));
    }

    public function showForThread(Psr7Request $request, int|string $threadId): Psr7Response
    {
        $poll = $this->polls->findByThreadId((int)$threadId);
        if (!$poll instanceof Poll) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }
        return $this->show($request, (int)$poll->id);
    }

    public function results(Psr7Request $request, int|string $id): Psr7Response
    {
        return $this->show($request, $id);
    }

    public function vote(Psr7Request $request, int|string $id): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $body = $this->extractBody($request);

        $optionIds = isset($body['option_ids']) && is_array($body['option_ids'])
            ? array_values(array_unique(array_map('intval', $body['option_ids'])))
            : (isset($body['option_id']) ? [(int)$body['option_id']] : []);

        try {
            $result = $this->voteAction->execute((int)$id, $userId, $optionIds);
            return $this->jsonResponse($result);
        } catch (HttpException $e) {
            return $this->jsonError($e->getMessage(), $e->getStatusCode());
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 500);
        }
    }

    public function createForThread(Psr7Request $request, int|string $threadId): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $body = $this->extractBody($request);
        $tenantId = $this->extractTenantId($request);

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
        $body = $this->extractBody($request);
        $tenantId = $this->extractTenantId($request);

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
        $tenantId = $this->extractTenantId($request);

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
        $body = $this->extractBody($request);
        $newExpiresAt = isset($body['expires_at']) ? (string)$body['expires_at'] : null;
        $tenantId = $this->extractTenantId($request);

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
        $tenantId = $this->extractTenantId($request);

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

    private function extractBody(Psr7Request $request): array
    {
        $parsed = $request->getParsedBody();
        if (is_array($parsed) && !empty($parsed)) {
            return $parsed;
        }

        $decoded = json_decode((string)$request->getBody(), true);
        return is_array($decoded) ? $decoded : [];
    }

    private function extractTenantId(Psr7Request $request): ?int
    {
        $tenantAttr = $request->getAttribute('tenant_id');
        return is_numeric($tenantAttr) ? (int)$tenantAttr : null;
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
