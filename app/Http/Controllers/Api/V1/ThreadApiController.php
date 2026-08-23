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

class ThreadApiController extends ApiController
{
    private EntityManager $em;
    private CommandBus $commandBus;

    public function __construct(?EntityManager $em = null, ?CommandBus $commandBus = null)
    {
        $this->em = $em ?? new EntityManager();
        $this->commandBus = $commandBus ?? new CommandBus(null, $this->em);
        $this->commandBus->register(CreateThreadCommand::class, new CreateThreadHandler($this->em));
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $threads = $this->em->findBy(Thread::class, [], ['id' => 'DESC'], 20);
        return $this->jsonResponse(['data' => ThreadResource::collection($threads)]);
    }

    public function show(Psr7Request $request, int $id): Psr7Response
    {
        /** @var Thread|null $thread */
        $thread = $this->em->find(Thread::class, $id);
        if (!$thread) {
            return $this->jsonError('Thread not found', 404);
        }
        return $this->jsonResponse(['data' => ThreadResource::toArray($thread)]);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = json_decode($request->getBody()->getContents(), true) ?? $request->getParsedBody();

        $categoryId = (int)($body['category_id'] ?? 1);
        $userId = (int)($body['user_id'] ?? 1);
        $title = (string)($body['title'] ?? '');
        $content = (string)($body['content'] ?? '');

        try {
            $cmd = new CreateThreadCommand($categoryId, $userId, $title, $content);
            /** @var Thread $thread */
            $thread = $this->commandBus->dispatch($cmd);

            return $this->jsonResponse(['data' => ThreadResource::toArray($thread)], 201);
        } catch (\InvalidArgumentException $e) {
            $errors = json_decode($e->getMessage(), true) ?? ['error' => $e->getMessage()];
            return $this->jsonError('validation.failed', 422, $errors);
        }
    }

    public function update(Psr7Request $request, int $id): Psr7Response
    {
        /** @var Thread|null $thread */
        $thread = $this->em->find(Thread::class, $id);
        if (!$thread) {
            return $this->jsonError('Thread not found', 404);
        }

        $body = json_decode($request->getBody()->getContents(), true) ?? [];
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
        /** @var Thread|null $thread */
        $thread = $this->em->find(Thread::class, $id);
        if (!$thread) {
            return $this->jsonError('Thread not found', 404);
        }

        $this->em->delete($thread);
        return $this->jsonResponse(['message' => 'Thread deleted successfully']);
    }

    public function lock(Psr7Request $request, int $id): Psr7Response
    {
        /** @var Thread|null $thread */
        $thread = $this->em->find(Thread::class, $id);
        if (!$thread) {
            return $this->jsonError('Thread not found', 404);
        }

        $thread->is_locked = true;
        $thread->updated_at = date('Y-m-d H:i:s');
        $this->em->save($thread);

        return $this->jsonResponse(['data' => ThreadResource::toArray($thread)]);
    }

    public function pin(Psr7Request $request, int $id): Psr7Response
    {
        /** @var Thread|null $thread */
        $thread = $this->em->find(Thread::class, $id);
        if (!$thread) {
            return $this->jsonError('Thread not found', 404);
        }

        $thread->is_sticky = true;
        $thread->updated_at = date('Y-m-d H:i:s');
        $this->em->save($thread);

        return $this->jsonResponse(['data' => ThreadResource::toArray($thread)]);
    }
}
