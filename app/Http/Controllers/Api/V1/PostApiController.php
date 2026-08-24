<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Api\resources\PostResource;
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
        return $this->jsonResponse(['data' => PostResource::collection($posts)]);
    }

    public function show(Psr7Request $request, int $id): Psr7Response
    {
        /** @var Post|null $post */
        $post = $this->em->find(Post::class, $id);
        if (!$post) {
            return $this->jsonError($this->translator->trans('error.not_found'), 404);
        }
        return $this->jsonResponse(['data' => PostResource::toArray($post)]);
    }

    public function store(Psr7Request $request, int $threadId): Psr7Response
    {
        $body = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        $content = trim($body['content'] ?? '');
        $userId = (int)($request->getAttribute('user_id') ?? $body['user_id'] ?? 1);

        if (!$content) {
            return $this->jsonError($this->translator->trans('validation.required', ['field' => 'content']), 422);
        }

        /** @var Thread|null $thread */
        $thread = $this->em->find(Thread::class, $threadId);
        if (!$thread) {
            return $this->jsonError($this->translator->trans('error.not_found'), 404);
        }

        $post = new Post();
        $post->thread_id = $threadId;
        $post->user_id = $userId;
        $post->content = \App\Security\XssFilter::cleanHtml($content);
        $post->created_at = date('Y-m-d H:i:s');
        $post->updated_at = date('Y-m-d H:i:s');
        $this->em->save($post);

        return $this->jsonResponse([
            'message' => $this->translator->trans('messages.post_created'),
            'data' => PostResource::toArray($post),
        ], 201);
    }

    public function update(Psr7Request $request, int $id): Psr7Response
    {
        /** @var Post|null $post */
        $post = $this->em->find(Post::class, $id);
        if (!$post) {
            return $this->jsonError($this->translator->trans('error.not_found'), 404);
        }

        $currentUserId = (int)($request->getAttribute('user_id') ?? 1);
        $isAdmin = (bool)($request->getAttribute('is_admin') ?? false);

        // IDOR Authorization check: user must be post owner or admin
        if ($post->user_id !== $currentUserId && !$isAdmin) {
            return $this->jsonError($this->translator->trans('error.forbidden'), 403);
        }

        $body = json_decode((string)$request->getBody(), true) ?? [];
        if (isset($body['content'])) {
            $post->content = \App\Security\XssFilter::cleanHtml(trim((string)$body['content']));
        }
        $post->updated_at = date('Y-m-d H:i:s');
        $this->em->save($post);

        return $this->jsonResponse(['data' => PostResource::toArray($post)]);
    }

    public function delete(Psr7Request $request, int $id): Psr7Response
    {
        /** @var Post|null $post */
        $post = $this->em->find(Post::class, $id);
        if (!$post) {
            return $this->jsonError($this->translator->trans('error.not_found'), 404);
        }

        $currentUserId = (int)($request->getAttribute('user_id') ?? 1);
        $isAdmin = (bool)($request->getAttribute('is_admin') ?? false);

        // IDOR Authorization check: user must be post owner or admin
        if ($post->user_id !== $currentUserId && !$isAdmin) {
            return $this->jsonError($this->translator->trans('error.forbidden'), 403);
        }

        $this->em->delete($post);
        return $this->jsonResponse(['message' => $this->translator->trans('messages.deleted_successfully')]);
    }
}
