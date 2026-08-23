<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Database\EntityManager;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;

class PostApiController extends ApiController
{
    private EntityManager $em;
    private Translator $translator;

    public function __construct(?EntityManager $em = null, ?Translator $translator = null)
    {
        $this->em = $em ?? new EntityManager();
        $this->translator = $translator ?? new Translator();
    }

    public function index(Psr7Request $request, int $threadId): Psr7Response
    {
        $posts = $this->em->findBy(Post::class, ['thread_id' => $threadId], ['id' => 'ASC']);
        $items = array_map(fn(Post $p) => [
            'id' => $p->id,
            'thread_id' => $p->thread_id,
            'user_id' => $p->user_id,
            'content' => $p->content,
            'created_at' => $p->created_at,
        ], $posts);

        return $this->jsonResponse($items);
    }

    public function store(Psr7Request $request, int $threadId): Psr7Response
    {
        $body = json_decode($request->getBody()->getContents(), true) ?? [];
        $content = trim($body['content'] ?? '');
        $userId = (int)($body['user_id'] ?? 1);

        if (!$content) {
            return $this->jsonError($this->translator->trans('validation.required', ['field' => 'content']), 422);
        }

        /** @var Thread|null $thread */
        $thread = $this->em->find(Thread::class, $threadId);
        if (!$thread) {
            return $this->jsonError('Thread not found', 404);
        }

        $post = new Post();
        $post->thread_id = $threadId;
        $post->user_id = $userId;
        $post->content = $content;
        $post->created_at = date('Y-m-d H:i:s');
        $this->em->save($post);

        return $this->jsonResponse([
            'message' => $this->translator->trans('messages.post_created'),
            'post' => [
                'id' => $post->id,
                'thread_id' => $post->thread_id,
                'user_id' => $post->user_id,
                'content' => $post->content,
                'created_at' => $post->created_at,
            ],
        ], 201);
    }
}
