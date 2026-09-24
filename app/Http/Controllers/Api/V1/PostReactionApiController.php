<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\RealtimeStreamProviderInterface;
use App\Core\Config;
use App\Cqrs\Commands\Reaction\AddPostReactionCommand;
use App\Cqrs\Commands\Reaction\AddPostReactionHandler;
use App\Cqrs\Commands\Reaction\RemovePostReactionCommand;
use App\Cqrs\Commands\Reaction\RemovePostReactionHandler;
use App\Domain\Enums\ReactionType;
use App\Domain\Repositories\PostReactionRepositoryInterface;
use App\Exceptions\NotFoundException;
use App\Exceptions\UnauthorizedException;
use App\Exceptions\ValidationException;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\NotificationRepositoryInterface;
use App\Shared\Application\Bus\CommandBusInterface;

class PostReactionApiController extends ApiController
{
    private PostReactionRepositoryInterface $repository;
    private Translator $translator;
    private ?RealtimeStreamProviderInterface $streamProvider;
    private ?CommandBusInterface $commandBus;
    private ?PostRepositoryInterface $posts;
    private ?NotificationRepositoryInterface $notifications;

    public function __construct(
        PostReactionRepositoryInterface $repository,
        Translator $translator,
        ?CommandBusInterface $commandBus = null,
        ?RealtimeStreamProviderInterface $streamProvider = null,
        ?PostRepositoryInterface $posts = null,
        ?NotificationRepositoryInterface $notifications = null
    ) {
        $this->repository = $repository;
        $this->translator = $translator;
        $this->commandBus = $commandBus;
        $this->streamProvider = $streamProvider;
        $this->posts = $posts;
        $this->notifications = $notifications;
    }

    public function add(Psr7Request $request, int|string $id, string $type): Psr7Response
    {
        $postId = (int)$id;
        if (!Config::get('features.reactions.enabled', true)) {
            return $this->jsonError($this->translator->trans('reactions.errors.disabled'), 410);
        }

        if (!ReactionType::isValid($type)) {
            return $this->jsonError($this->translator->trans('reactions.errors.invalid_type'), 422);
        }

        try {
            $userId = $this->authenticatedUserId($request);
        } catch (UnauthorizedException $e) {
            return $this->jsonError($e->getMessage(), 401);
        }

        $tenantId = (int)$request->getAttribute('tenant_id', 1);
        if ($tenantId <= 0) {
            $tenantId = 1;
        }

        try {
            if ($this->commandBus !== null) {
                $this->commandBus->dispatch(new AddPostReactionCommand($tenantId, $postId, $userId, $type));
            } elseif ($this->posts !== null) {
                $handler = new AddPostReactionHandler($this->repository, $this->posts, $this->streamProvider, $this->notifications);
                $handler->handle(new AddPostReactionCommand($tenantId, $postId, $userId, $type));
            }
        } catch (NotFoundException) {
            return $this->jsonError($this->translator->trans('messages.not_found'), 404);
        } catch (ValidationException $e) {
            return $this->jsonError($e->getMessage(), 422);
        }

        $summaries = $this->repository->summariesForPosts($tenantId, [$postId], $userId);
        $summary = $summaries[$postId] ?? [
            'post_id' => $postId,
            'total' => 0,
            'reactions' => [],
        ];

        return $this->jsonResponse([
            'message' => $this->translator->trans('reactions.messages.added'),
            'summary' => $summary,
        ]);
    }

    public function remove(Psr7Request $request, int|string $id, string $type): Psr7Response
    {
        $postId = (int)$id;
        if (!Config::get('features.reactions.enabled', true)) {
            return $this->jsonError($this->translator->trans('reactions.errors.disabled'), 410);
        }

        if (!ReactionType::isValid($type)) {
            return $this->jsonError($this->translator->trans('reactions.errors.invalid_type'), 422);
        }

        try {
            $userId = $this->authenticatedUserId($request);
        } catch (UnauthorizedException $e) {
            return $this->jsonError($e->getMessage(), 401);
        }

        $tenantId = (int)$request->getAttribute('tenant_id', 1);
        if ($tenantId <= 0) {
            $tenantId = 1;
        }

        try {
            if ($this->commandBus !== null) {
                $this->commandBus->dispatch(new RemovePostReactionCommand($tenantId, $postId, $userId, $type));
            } elseif ($this->posts !== null) {
                $handler = new RemovePostReactionHandler($this->repository, $this->posts, $this->streamProvider);
                $handler->handle(new RemovePostReactionCommand($tenantId, $postId, $userId, $type));
            }
        } catch (NotFoundException) {
            return $this->jsonError($this->translator->trans('messages.not_found'), 404);
        } catch (ValidationException $e) {
            return $this->jsonError($e->getMessage(), 422);
        }

        return new Psr7Response(204);
    }

    public function summary(Psr7Request $request, int|string $id): Psr7Response
    {
        $postId = (int)$id;
        if (!Config::get('features.reactions.enabled', true)) {
            return $this->jsonError($this->translator->trans('reactions.errors.disabled'), 410);
        }

        $userId = $this->currentUserId($request);
        $tenantId = (int)$request->getAttribute('tenant_id', 1);
        if ($tenantId <= 0) {
            $tenantId = 1;
        }

        $summaries = $this->repository->summariesForPosts($tenantId, [$postId], $userId > 0 ? $userId : null);
        $summary = $summaries[$postId] ?? [
            'post_id' => $postId,
            'total' => 0,
            'reactions' => [],
        ];

        return $this->jsonResponse([
            'summary' => $summary,
        ]);
    }

    public function available(Psr7Request $request): Psr7Response
    {
        return $this->jsonResponse([
            'types' => ReactionType::values(),
            'emoji_map' => ReactionType::getEmojiMap(),
        ]);
    }
}
