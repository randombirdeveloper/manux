<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\DiffRendererInterface;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Api\resources\PostResource;
use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Post;
use App\Domain\Entities\PostRevision;
use App\Domain\Entities\Thread;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;

class PostApiController extends ApiController
{
    private EntityStoreInterface $em;
    private Translator $translator;
    private PrincipalAuthorizationInterface $authorization;
    private DiffRendererInterface $diffRenderer;

    public function __construct(
        ?EntityStoreInterface $em = null,
        ?Translator $translator = null,
        ?PrincipalAuthorizationInterface $authorization = null,
        ?DiffRendererInterface $diffRenderer = null
    ) {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->authorization = $authorization ?? (function_exists('app') && app()->has(PrincipalAuthorizationInterface::class) ? app(PrincipalAuthorizationInterface::class) : new class implements PrincipalAuthorizationInterface {
            public function allows(int $userId, string $permission): bool { return true; }
            public function roleId(int $userId): ?int { return 1; }
        });
        $this->diffRenderer = $diffRenderer ?? (function_exists('app') && app()->has(DiffRendererInterface::class) ? app(DiffRendererInterface::class) : new class implements DiffRendererInterface {
            public function renderLineDiff(string $oldText, string $newText): string {
                return "<div class='diff-block'><ins class='diff-added'>" . htmlspecialchars($newText, ENT_QUOTES, 'UTF-8') . "</ins></div>";
            }
            public function renderWordDiff(string $oldText, string $newText): string {
                return "<div class='diff-block'><ins class='diff-added'>" . htmlspecialchars($newText, ENT_QUOTES, 'UTF-8') . "</ins></div>";
            }
        });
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
        if (!is_array($body)) {
            $parsed = $request->getParsedBody();
            $body = is_array($parsed) ? $parsed : [];
        }

        if (isset($body['content'])) {
            $newContent = \App\Security\XssFilter::cleanHtml(trim((string)$body['content']));
            if ($newContent !== $post->content) {
                $revision = new PostRevision();
                $revision->post_id = (int)$post->id;
                $revision->user_id = $currentUserId;
                $revision->old_content = $post->content;
                $revision->new_content = $newContent;
                $revision->edit_reason = isset($body['reason']) ? trim((string)$body['reason']) : (isset($body['edit_reason']) ? trim((string)$body['edit_reason']) : null);
                $revision->created_at = date('Y-m-d H:i:s');
                $this->em->save($revision);

                $post->content = $newContent;
            }
        }
        $post->updated_at = date('Y-m-d H:i:s');
        $this->em->save($post);

        return $this->jsonResponse(PostResource::toArray($post));
    }

    public function revisions(Psr7Request $request, int $id): Psr7Response
    {
        $post = $this->em->find(Post::class, $id);
        if (!$post instanceof Post) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }

        $revisions = $this->em->findBy(PostRevision::class, ['post_id' => $id], ['id' => 'DESC']);
        $data = array_map(function (PostRevision $r) {
            return [
                'id' => $r->id,
                'post_id' => $r->post_id,
                'user_id' => $r->user_id,
                'edit_reason' => $r->edit_reason,
                'created_at' => $r->created_at,
                'old_content_preview' => mb_substr($r->old_content, 0, 100),
                'new_content_preview' => mb_substr($r->new_content, 0, 100),
            ];
        }, $revisions);

        return $this->jsonResponse($data);
    }

    public function revisionDetail(Psr7Request $request, int $id, int $revId): Psr7Response
    {
        $revision = $this->em->find(PostRevision::class, $revId);
        if (!$revision instanceof PostRevision || $revision->post_id !== $id) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }

        $lineDiff = $this->diffRenderer->renderLineDiff($revision->old_content, $revision->new_content);
        $wordDiff = $this->diffRenderer->renderWordDiff($revision->old_content, $revision->new_content);

        return $this->jsonResponse([
            'id' => $revision->id,
            'post_id' => $revision->post_id,
            'user_id' => $revision->user_id,
            'old_content' => $revision->old_content,
            'new_content' => $revision->new_content,
            'edit_reason' => $revision->edit_reason,
            'created_at' => $revision->created_at,
            'line_diff_html' => $lineDiff,
            'word_diff_html' => $wordDiff,
        ]);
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
