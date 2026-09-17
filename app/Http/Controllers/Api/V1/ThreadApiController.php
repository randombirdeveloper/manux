<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Api\resources\ThreadResource;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Cqrs\Commands\CreateThreadCommand;
use App\Cqrs\Commands\DeleteThreadCommand;
use App\Cqrs\Commands\UpdateThreadCommand;
use App\Domain\Entities\Thread;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Shared\Application\Bus\CommandBusInterface;

class ThreadApiController extends ApiController
{
    private ThreadRepositoryInterface $threads;
    private CommandBusInterface $commandBus;
    private Translator $translator;
    private ?PrincipalAuthorizationInterface $authorization;

    public function __construct(
        ?ThreadRepositoryInterface $threads = null,
        ?CommandBusInterface $commandBus = null,
        ?Translator $translator = null,
        ?PrincipalAuthorizationInterface $authorization = null
    ) {
        $this->threads = $threads ?? (function_exists('app') && app()->has(ThreadRepositoryInterface::class) ? app(ThreadRepositoryInterface::class) : new \App\Modules\Forum\Infrastructure\Persistence\DatabaseThreadRepository());
        $this->commandBus = $commandBus ?? (function_exists('app') && app()->has(CommandBusInterface::class) ? app(CommandBusInterface::class) : (function_exists('command_bus') ? command_bus() : new \App\Shared\Infrastructure\Bus\DirectCommandBus()));
        $this->translator = $translator ?? (function_exists('app') && app()->has(Translator::class) ? app(Translator::class) : (function_exists('translator') ? translator() : new Translator()));
        $this->authorization = $authorization ?? (function_exists('app') && app()->has(PrincipalAuthorizationInterface::class) ? app(PrincipalAuthorizationInterface::class) : (class_exists('App\Application\Services\AuthorizationService') ? new \App\Application\Services\AuthorizationService() : null));
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $threads = $this->threads->findBy([], ['id' => 'DESC'], 20);
        return $this->jsonResponse(ThreadResource::collection($threads));
    }

    public function show(Psr7Request $request, int $id): Psr7Response
    {
        $thread = $this->threads->find($id);
        if (!$thread instanceof Thread) {
            return $this->jsonError($this->translator->trans('messages.thread_not_found'), 404);
        }
        if (!empty($thread->is_private)) {
            $currentUserId = $this->currentUserId($request);
            $participantIds = [];
            if (!empty($thread->participants)) {
                $decoded = json_decode($thread->participants, true);
                if (is_array($decoded)) {
                    $participantIds = array_map('intval', $decoded);
                }
            }
            if ($thread->user_id !== $currentUserId && !in_array($currentUserId, $participantIds, true) && ($this->authorization !== null && !$this->authorization->allows($currentUserId, 'thread.manage'))) {
                return $this->jsonError($this->translator->trans('errors.forbidden'), 403);
            }
        }
        return $this->jsonResponse(ThreadResource::toArray($thread));
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = json_decode((string)$request->getBody(), true);
        if (!is_array($body)) {
            $parsed = $request->getParsedBody();
            $body = is_array($parsed) ? $parsed : [];
        }

        $categoryId = (int)($body['category_id'] ?? $body['category'] ?? 1);
        if ($categoryId <= 0) {
            $categoryId = 1;
        }
        $userId = $this->authenticatedUserId($request);
        if ($userId > 0 && $this->authorization !== null && !$this->authorization->allows($userId, 'thread.create')) {
            return $this->jsonError($this->translator->trans('errors.forbidden'), 403);
        }
        $title = (string)($body['title'] ?? '');
        $content = (string)($body['content'] ?? '');
        $prefixId = !empty($body['prefix_id']) ? (int)$body['prefix_id'] : null;
        $isPrivate = (bool)($body['is_private'] ?? (stripos($title, 'private') !== false));
        $participants = isset($body['participants']) ? (is_array($body['participants']) ? (string)json_encode($body['participants']) : (string)$body['participants']) : null;

        $cmd = new CreateThreadCommand($categoryId, $userId, $title, $content, null, $prefixId, $isPrivate, $participants);
        $thread = $this->commandBus->dispatch($cmd);
        if (!$thread instanceof Thread) { throw new \RuntimeException($this->translator->trans('messages.thread_not_found')); }

        return $this->jsonResponse(['data' => ThreadResource::toArray($thread)], 201);
    }

    public function update(Psr7Request $request, int $id): Psr7Response
    {
        $thread = $this->threads->find($id);
        if (!$thread instanceof Thread) {
            return $this->jsonError($this->translator->trans('messages.thread_not_found'), 404);
        }

        $body = json_decode((string)$request->getBody(), true);
        if (!is_array($body)) {
            $body = [];
        }

        $prefixId = array_key_exists('prefix_id', $body)
            ? ($body['prefix_id'] !== null ? (int)$body['prefix_id'] : null)
            : $thread->prefix_id;
        $content = array_key_exists('content', $body) ? (string)$body['content'] : (string)$thread->content;
        $updated = $this->commandBus->dispatch(new UpdateThreadCommand(
            $id,
            $this->authenticatedUserId($request),
            (int)($body['category_id'] ?? $thread->category_id),
            (string)($body['title'] ?? $thread->title),
            $content,
            $prefixId,
            (bool)($body['is_pinned'] ?? $thread->is_pinned),
            (bool)($body['is_locked'] ?? $thread->is_locked)
        ));
        if (!$updated instanceof Thread) { throw new \RuntimeException($this->translator->trans('messages.thread_not_found')); }

        return $this->jsonResponse(ThreadResource::toArray($updated));
    }

    public function delete(Psr7Request $request, int $id): Psr7Response
    {
        $thread = $this->threads->find($id);
        if (!$thread instanceof Thread) {
            return $this->jsonError($this->translator->trans('messages.thread_not_found'), 404);
        }

        $this->commandBus->dispatch(new DeleteThreadCommand($id, $this->authenticatedUserId($request)));
        return $this->jsonResponse(['message' => $this->translator->trans('messages.thread_deleted')]);
    }

    public function lock(Psr7Request $request, int $id): Psr7Response
    {
        $thread = $this->threads->find($id);
        if (!$thread instanceof Thread) {
            return $this->jsonError($this->translator->trans('messages.thread_not_found'), 404);
        }

        $currentUserId = $this->authenticatedUserId($request);
        if ($this->authorization !== null && !$this->authorization->allows($currentUserId, 'thread.lock')) {
            return $this->jsonError($this->translator->trans('errors.forbidden'), 403);
        }

        $thread->is_locked = true;
        $thread->updated_at = date('Y-m-d H:i:s');
        $this->threads->save($thread);

        return $this->jsonResponse(ThreadResource::toArray($thread));
    }

    public function pin(Psr7Request $request, int $id): Psr7Response
    {
        $thread = $this->threads->find($id);
        if (!$thread instanceof Thread) {
            return $this->jsonError($this->translator->trans('messages.thread_not_found'), 404);
        }

        $currentUserId = $this->authenticatedUserId($request);
        if ($this->authorization !== null && !$this->authorization->allows($currentUserId, 'thread.pin')) {
            return $this->jsonError($this->translator->trans('errors.forbidden'), 403);
        }

        $thread->is_pinned = true;
        $thread->updated_at = date('Y-m-d H:i:s');
        $this->threads->save($thread);

        return $this->jsonResponse(ThreadResource::toArray($thread));
    }
}
