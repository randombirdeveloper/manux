<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Api\resources\PostResource;
use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;

class PostApiController extends ApiController
{
    private EntityStoreInterface $em;
    private Translator $translator;
    private PrincipalAuthorizationInterface $authorization;

    public function __construct(?EntityStoreInterface $em = null, ?Translator $translator = null, ?PrincipalAuthorizationInterface $authorization = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->authorization = $authorization ?? app(PrincipalAuthorizationInterface::class);
    }

    public function index(Psr7Request $request, int $threadId): Psr7Response
    {
        $posts = $this->em->findBy(Post::class, ['thread_id' => $threadId], ['id' => 'ASC']);
        return $this->jsonResponse(['data' => PostResource::collection($posts)]);
    }

    public function show(Psr7Request $request, int $id): Psr7Response
    {
        $post = $this->em->find(Post::class, $id);
        if (!$post instanceof Post) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }
        return $this->jsonResponse(['data' => PostResource::toArray($post)]);
    }

    public function store(Psr7Request $request, int $threadId): Psr7Response
    {
        $body = json_decode((string)$request->getBody(), true);
        if (!is_array($body)) {
            $parsed = $request->getParsedBody();
            $body = is_array($parsed) ? $parsed : [];
        }
        $content = trim((string)($body['content'] ?? ''));
        $userId = $this->authenticatedUserId($request);

        if (!$content) {
            return $this->jsonError($this->translator->trans('validation.required', ['field' => __('validation.fields.content')]), 422);
        }

        $thread = $this->em->find(Thread::class, $threadId);
        if (!$thread) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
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
        $post = $this->em->find(Post::class, $id);
        if (!$post instanceof Post) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }

        $currentUserId = $this->authenticatedUserId($request);
        if ($post->user_id !== $currentUserId && !$this->authorization->allows($currentUserId, 'post.edit_any')) {
            return $this->jsonError($this->translator->trans('errors.forbidden'), 403);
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
        $post = $this->em->find(Post::class, $id);
        if (!$post instanceof Post) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }

        $currentUserId = $this->authenticatedUserId($request);
        if ($post->user_id !== $currentUserId && !$this->authorization->allows($currentUserId, 'post.delete_any')) {
            return $this->jsonError($this->translator->trans('errors.forbidden'), 403);
        }

        $this->em->delete($post);
        return $this->jsonResponse(['message' => $this->translator->trans('messages.deleted_successfully')]);
    }
}
