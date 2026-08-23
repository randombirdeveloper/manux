<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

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
        $items = array_map(fn(Thread $t) => [
            'id' => $t->id,
            'title' => $t->title,
            'slug' => $t->slug,
            'views' => $t->views,
            'category_id' => $t->category_id,
            'user_id' => $t->user_id,
            'created_at' => $t->created_at,
        ], $threads);

        return $this->jsonResponse($items);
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
            $thread = $this->commandBus->dispatch($cmd);

            return $this->jsonResponse([
                'id' => $thread->id,
                'title' => $thread->title,
                'slug' => $thread->slug,
            ], 201);
        } catch (\InvalidArgumentException $e) {
            $errors = json_decode($e->getMessage(), true) ?? ['error' => $e->getMessage()];
            return $this->jsonError('validation.failed', 422, $errors);
        }
    }
}
