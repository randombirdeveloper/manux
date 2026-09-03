<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\RealtimeStreamProviderInterface;
use App\Core\Config;
use App\Cqrs\Commands\Reaction\AddPostReactionCommand;
use App\Cqrs\Commands\Reaction\AddPostReactionHandler;
use App\Cqrs\Commands\Reaction\RemovePostReactionCommand;
use App\Cqrs\Commands\Reaction\RemovePostReactionHandler;
use App\Domain\Enums\ReactionType;
use App\Domain\Repositories\PostReactionRepositoryInterface;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;

class PostReactionApiController extends ApiController
{
    private PostReactionRepositoryInterface $repository;
    private EntityStoreInterface $em;
    private Translator $translator;
    private ?RealtimeStreamProviderInterface $streamProvider;

    public function __construct(
        PostReactionRepositoryInterface $repository,
        EntityStoreInterface $em,
        Translator $translator,
        ?RealtimeStreamProviderInterface $streamProvider = null
    ) {
        $this->repository = $repository;
        $this->em = $em;
        $this->translator = $translator;
        $this->streamProvider = $streamProvider;
    }

    public function add(Psr7Request $request, int|string $postId, string $type): Psr7Response
    {
        if (!Config::get('features.reactions.enabled', true)) {
            return $this->jsonError($this->translator->trans('reactions.errors.disabled'), 410);
        }

        if (!ReactionType::isValid($type)) {
            return $this->jsonError($this->translator->trans('reactions.errors.invalid_type'), 422);
        }

        $userId = $this->authenticatedUserId($request);
        $tenantId = (int)$request->getAttribute('tenant_id', 1);
        if ($tenantId <= 0) {
            $tenantId = 1;
        }

        $handler = new AddPostReactionHandler($this->repository, $this->em, $this->streamProvider);
        try {
            $handler->handle(new AddPostReactionCommand($tenantId, (int)$postId, $userId, $type));
        } catch (NotFoundException) {
            return $this->jsonError($this->translator->trans('messages.not_found'), 404);
        } catch (ValidationException $e) {
            return $this->jsonError($e->getMessage(), 422);
        }

        $summaries = $this->repository->summariesForPosts($tenantId, [(int)$postId], $userId);
        $summary = $summaries[(int)$postId] ?? [
            'post_id' => (int)$postId,
            'total' => 0,
            'reactions' => [],
        ];

        return $this->jsonResponse([
            'message' => $this->translator->trans('reactions.messages.added'),
            'summary' => $summary,
        ]);
    }

    public function remove(Psr7Request $request, int|string $postId, string $type): Psr7Response
    {
        if (!Config::get('features.reactions.enabled', true)) {
            return $this->jsonError($this->translator->trans('reactions.errors.disabled'), 410);
        }

        if (!ReactionType::isValid($type)) {
            return $this->jsonError($this->translator->trans('reactions.errors.invalid_type'), 422);
        }

        $userId = $this->authenticatedUserId($request);
        $tenantId = (int)$request->getAttribute('tenant_id', 1);
        if ($tenantId <= 0) {
            $tenantId = 1;
        }

        $handler = new RemovePostReactionHandler($this->repository, $this->em, $this->streamProvider);
        try {
            $handler->handle(new RemovePostReactionCommand($tenantId, (int)$postId, $userId, $type));
        } catch (NotFoundException) {
            return $this->jsonError($this->translator->trans('messages.not_found'), 404);
        } catch (ValidationException $e) {
            return $this->jsonError($e->getMessage(), 422);
        }

        return new Psr7Response(204);
    }

    public function summary(Psr7Request $request, int|string $postId): Psr7Response
    {
        if (!Config::get('features.reactions.enabled', true)) {
            return $this->jsonError($this->translator->trans('reactions.errors.disabled'), 410);
        }

        $userId = $this->currentUserId($request);
        $tenantId = (int)$request->getAttribute('tenant_id', 1);
        if ($tenantId <= 0) {
            $tenantId = 1;
        }

        $summaries = $this->repository->summariesForPosts($tenantId, [(int)$postId], $userId > 0 ? $userId : null);
        $summary = $summaries[(int)$postId] ?? [
            'post_id' => (int)$postId,
            'total' => 0,
            'reactions' => [],
        ];

        return $this->jsonResponse([
            'summary' => $summary,
        ]);
    }
}
