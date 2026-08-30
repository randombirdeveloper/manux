<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Api\resources\ThreadResource;
use App\Cqrs\CommandBus;
use App\Cqrs\Commands\CreateThreadCommand;
use App\Cqrs\Commands\CreateThreadHandler;
use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Thread;
use App\Http\Psr7Request;
use App\Http\Psr7Response;

use App\I18n\Translator;

class ThreadApiController extends ApiController
{
    private EntityStoreInterface $em;
    private CommandBus $commandBus;
    private Translator $translator;
    private PrincipalAuthorizationInterface $authorization;

    public function __construct(?EntityStoreInterface $em = null, ?CommandBus $commandBus = null, ?Translator $translator = null, ?PrincipalAuthorizationInterface $authorization = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->commandBus = $commandBus ?? app(CommandBus::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->authorization = $authorization ?? (function_exists('app') && app()->has(PrincipalAuthorizationInterface::class) ? app(PrincipalAuthorizationInterface::class) : new class implements PrincipalAuthorizationInterface {
            public function allows(int $userId, string $permission): bool { return true; }
            public function roleId(int $userId): ?int { return 1; }
        });
        $this->commandBus->register(CreateThreadCommand::class, new CreateThreadHandler($this->em));
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $threads = $this->em->findBy(Thread::class, [], ['id' => 'DESC'], 20);
        return $this->jsonResponse(ThreadResource::collection($threads));
    }

    public function show(Psr7Request $request, int $id): Psr7Response
    {
        $thread = $this->em->find(Thread::class, $id);
        if (!$thread instanceof Thread) {
            return $this->jsonError($this->translator->trans('messages.thread_not_found'), 404);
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

        $categoryId = (int)($body['category_id'] ?? 1);
        $userId = $this->authenticatedUserId($request);
        $title = (string)($body['title'] ?? '');
        $content = (string)($body['content'] ?? '');
        $prefixId = isset($body['prefix_id']) && $body['prefix_id'] !== null ? (int)$body['prefix_id'] : null;

        $cmd = new CreateThreadCommand($categoryId, $userId, $title, $content, $prefixId);
        $thread = $this->commandBus->dispatch($cmd);
        assert($thread instanceof Thread);

        return $this->jsonResponse(['data' => ThreadResource::toArray($thread)], 201);
    }

    public function update(Psr7Request $request, int $id): Psr7Response
    {
        $thread = $this->em->find(Thread::class, $id);
        if (!$thread instanceof Thread) {
            return $this->jsonError($this->translator->trans('messages.thread_not_found'), 404);
        }

        $currentUserId = $this->authenticatedUserId($request);
        if ($thread->user_id !== $currentUserId && !$this->authorization->allows($currentUserId, 'thread.edit_any')) {
            return $this->jsonError($this->translator->trans('errors.forbidden'), 403);
        }

        $body = json_decode((string)$request->getBody(), true);
        if (is_array($body)) {
            if (isset($body['title'])) {
                $thread->title = (string)$body['title'];
            }
            if (isset($body['content'])) {
                $thread->content = (string)$body['content'];
            }
            if (array_key_exists('prefix_id', $body)) {
                $prefixId = $body['prefix_id'] !== null ? (int)$body['prefix_id'] : null;
                $thread->prefix_id = $prefixId;
                if ($prefixId !== null && $prefixId > 0) {
                    $prefix = $this->em->find(\App\Domain\Entities\ThreadPrefix::class, $prefixId);
                    if ($prefix instanceof \App\Domain\Entities\ThreadPrefix) {
                        if (!empty($prefix->auto_lock)) {
                            $thread->is_locked = true;
                        }
                        if (!empty($prefix->auto_pin)) {
                            $thread->is_pinned = true;
                        }
                    }
                }
            }
        }
        $thread->updated_at = date('Y-m-d H:i:s');
        $this->em->save($thread);

        return $this->jsonResponse(ThreadResource::toArray($thread));
    }

    public function delete(Psr7Request $request, int $id): Psr7Response
    {
        $thread = $this->em->find(Thread::class, $id);
        if (!$thread instanceof Thread) {
            return $this->jsonError($this->translator->trans('messages.thread_not_found'), 404);
        }

        $currentUserId = $this->authenticatedUserId($request);
        if ($thread->user_id !== $currentUserId && !$this->authorization->allows($currentUserId, 'thread.delete_any')) {
            return $this->jsonError($this->translator->trans('errors.forbidden'), 403);
        }

        $this->em->delete($thread);
        return $this->jsonResponse(['message' => $this->translator->trans('messages.thread_deleted')]);
    }

    public function lock(Psr7Request $request, int $id): Psr7Response
    {
        $thread = $this->em->find(Thread::class, $id);
        if (!$thread instanceof Thread) {
            return $this->jsonError($this->translator->trans('messages.thread_not_found'), 404);
        }

        $currentUserId = $this->authenticatedUserId($request);
        if (!$this->authorization->allows($currentUserId, 'thread.lock')) {
            return $this->jsonError($this->translator->trans('errors.forbidden'), 403);
        }

        $thread->is_locked = true;
        $thread->updated_at = date('Y-m-d H:i:s');
        $this->em->save($thread);

        return $this->jsonResponse(ThreadResource::toArray($thread));
    }

    public function pin(Psr7Request $request, int $id): Psr7Response
    {
        $thread = $this->em->find(Thread::class, $id);
        if (!$thread instanceof Thread) {
            return $this->jsonError($this->translator->trans('messages.thread_not_found'), 404);
        }

        $currentUserId = $this->authenticatedUserId($request);
        if (!$this->authorization->allows($currentUserId, 'thread.pin')) {
            return $this->jsonError($this->translator->trans('errors.forbidden'), 403);
        }

        $thread->is_pinned = true;
        $thread->updated_at = date('Y-m-d H:i:s');
        $this->em->save($thread);

        return $this->jsonResponse(ThreadResource::toArray($thread));
    }
}
