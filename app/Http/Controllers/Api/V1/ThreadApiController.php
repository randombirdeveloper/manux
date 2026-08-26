<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Api\resources\ThreadResource;
use App\Cqrs\CommandBus;
use App\Cqrs\Commands\CreateThreadCommand;
use App\Cqrs\Commands\CreateThreadHandler;
use App\Database\EntityManager;
use App\Domain\Entities\Thread;
use App\Http\Psr7Request;
use App\Http\Psr7Response;

use App\I18n\Translator;

class ThreadApiController extends ApiController
{
    private EntityManager $em;
    private CommandBus $commandBus;
    private Translator $translator;

    public function __construct(?EntityManager $em = null, ?CommandBus $commandBus = null, ?Translator $translator = null)
    {
        $this->em = $em ?? new EntityManager();
        $this->commandBus = $commandBus ?? new CommandBus(null, $this->em);
        $this->translator = $translator ?? new Translator();
        $this->commandBus->register(CreateThreadCommand::class, new CreateThreadHandler($this->em));
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $threads = $this->em->findBy(Thread::class, [], ['id' => 'DESC'], 20);
        return $this->jsonResponse(['data' => ThreadResource::collection($threads)]);
    }

    public function show(Psr7Request $request, int $id): Psr7Response
    {

        $thread = $this->em->find(Thread::class, $id);
        if (!$thread) {
            return $this->jsonError($this->translator->trans('messages.thread_not_found'), 404);
        }
        return $this->jsonResponse(['data' => ThreadResource::toArray($thread)]);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];

        $categoryId = (int)($body['category_id'] ?? 1);
        $userId = (int)($request->getAttribute('auth_user_id') ?? $request->getAttribute('user_id') ?? $body['user_id'] ?? 1);
        $title = (string)($body['title'] ?? '');
        $content = (string)($body['content'] ?? '');

        $cmd = new CreateThreadCommand($categoryId, $userId, $title, $content);

        $thread = $this->commandBus->dispatch($cmd);

        return $this->jsonResponse(['data' => ThreadResource::toArray($thread)], 201);
    }

    public function update(Psr7Request $request, int $id): Psr7Response
    {
        $thread = $this->em->find(Thread::class, $id);
        if (!$thread) {
            return $this->jsonError($this->translator->trans('messages.thread_not_found'), 404);
        }

        $authAttr = $request->getAttribute('auth_user_id') ?? $request->getAttribute('user_id');
        if ($authAttr !== null) {
            $currentUserId = (int)$authAttr;
            $isAdmin = (bool)($request->getAttribute('is_admin') ?? false);
            if ($thread->user_id !== $currentUserId && !$isAdmin) {
                return $this->jsonError($this->translator->trans('error.forbidden'), 403);
            }
        }

        $body = json_decode((string)$request->getBody(), true) ?? [];
        if (isset($body['title'])) {
            $thread->title = (string)$body['title'];
        }
        if (isset($body['content'])) {
            $thread->content = (string)$body['content'];
        }
        $thread->updated_at = date('Y-m-d H:i:s');
        $this->em->save($thread);

        return $this->jsonResponse(['data' => ThreadResource::toArray($thread)]);
    }

    public function delete(Psr7Request $request, int $id): Psr7Response
    {
        $thread = $this->em->find(Thread::class, $id);
        if (!$thread) {
            return $this->jsonError($this->translator->trans('messages.thread_not_found'), 404);
        }

        $authAttr = $request->getAttribute('auth_user_id') ?? $request->getAttribute('user_id');
        if ($authAttr !== null) {
            $currentUserId = (int)$authAttr;
            $isAdmin = (bool)($request->getAttribute('is_admin') ?? false);
            if ($thread->user_id !== $currentUserId && !$isAdmin) {
                return $this->jsonError($this->translator->trans('error.forbidden'), 403);
            }
        }

        $this->em->delete($thread);
        return $this->jsonResponse(['message' => $this->translator->trans('messages.thread_deleted')]);
    }

    public function lock(Psr7Request $request, int $id): Psr7Response
    {
        $thread = $this->em->find(Thread::class, $id);
        if (!$thread) {
            return $this->jsonError($this->translator->trans('messages.thread_not_found'), 404);
        }

        $authAttr = $request->getAttribute('auth_user_id') ?? $request->getAttribute('user_id');
        if ($authAttr !== null) {
            $currentUserId = (int)$authAttr;
            $isAdmin = (bool)($request->getAttribute('is_admin') ?? false);
            if ($thread->user_id !== $currentUserId && !$isAdmin) {
                return $this->jsonError($this->translator->trans('error.forbidden'), 403);
            }
        }

        $thread->is_locked = true;
        $thread->updated_at = date('Y-m-d H:i:s');
        $this->em->save($thread);

        return $this->jsonResponse(['data' => ThreadResource::toArray($thread)]);
    }

    public function pin(Psr7Request $request, int $id): Psr7Response
    {
        $thread = $this->em->find(Thread::class, $id);
        if (!$thread) {
            return $this->jsonError($this->translator->trans('messages.thread_not_found'), 404);
        }

        $authAttr = $request->getAttribute('auth_user_id') ?? $request->getAttribute('user_id');
        if ($authAttr !== null) {
            $currentUserId = (int)$authAttr;
            $isAdmin = (bool)($request->getAttribute('is_admin') ?? false);
            if ($thread->user_id !== $currentUserId && !$isAdmin) {
                return $this->jsonError($this->translator->trans('error.forbidden'), 403);
            }
        }

        $thread->is_pinned = true;
        $thread->updated_at = date('Y-m-d H:i:s');
        $this->em->save($thread);

        return $this->jsonResponse(['data' => ThreadResource::toArray($thread)]);
    }
}

