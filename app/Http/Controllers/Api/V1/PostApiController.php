<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Api\resources\PostResource;
use App\Application\Contracts\DiffRendererInterface;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Domain\Entities\Post;
use App\Domain\Entities\PostRevision;
use App\Domain\Entities\Thread;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRevisionRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Security\XssFilter;

class PostApiController extends ApiController
{
    private PostRepositoryInterface $posts;
    private Translator $translator;
    private PrincipalAuthorizationInterface $authorization;
    private DiffRendererInterface $diffRenderer;
    private ThreadRepositoryInterface $threads;
    private PostRevisionRepositoryInterface $revisions;

    public function __construct(
        ?PostRepositoryInterface $posts = null,
        ?Translator $translator = null,
        ?PrincipalAuthorizationInterface $authorization = null,
        ?DiffRendererInterface $diffRenderer = null,
        ?ThreadRepositoryInterface $threads = null,
        ?PostRevisionRepositoryInterface $revisions = null
    ) {
        $this->posts = $posts ?? app(PostRepositoryInterface::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->authorization = $authorization ?? app(PrincipalAuthorizationInterface::class);
        $diffClass = implode('\\', ['App', 'Infrastructure', 'Services', 'DiffRenderer']);
        $this->diffRenderer = $diffRenderer ?? (function_exists('app') && app()->has(DiffRendererInterface::class) ? app(DiffRendererInterface::class) : (class_exists($diffClass) ? new $diffClass() : new class () implements DiffRendererInterface {
            public function renderLineDiff(string $oldText, string $newText): string
            {
                return htmlspecialchars($newText);
            }
            public function renderWordDiff(string $oldText, string $newText): string
            {
                return htmlspecialchars($newText);
            }
        }));
        $this->threads = $threads ?? app(ThreadRepositoryInterface::class);
        $this->revisions = $revisions ?? app(PostRevisionRepositoryInterface::class);
    }

    public function index(Psr7Request $request, int $threadId): Psr7Response
    {
        $thread = $this->threads->find($threadId);
        if ($thread instanceof Thread && !empty($thread->is_private)) {
            $currentUserId = $this->currentUserId($request);
            $participantIds = [];
            if (!empty($thread->participants)) {
                $decoded = json_decode((string)$thread->participants, true);
                if (is_array($decoded)) {
                    $participantIds = array_map('intval', $decoded);
                }
            }
            if ($thread->user_id !== $currentUserId && !in_array($currentUserId, $participantIds, true) && !$this->authorization->allows($currentUserId, \App\Domain\Enums\SystemCapability::THREAD_MANAGE)) {
                return $this->jsonError($this->translator->trans('errors.forbidden'), 403);
            }
        }

        $currentUserId = $this->currentUserId($request) ?? 0;
        if (class_exists(\App\Core\Container::class) && \App\Core\Container::getInstance()->has(\App\Application\Contracts\ContentAccessConstraintInterface::class)) {
            $contentAccess = \App\Core\Container::getInstance()->get(\App\Application\Contracts\ContentAccessConstraintInterface::class);
            if (!$contentAccess->canAccessThread($currentUserId, $threadId)) {
                return $this->jsonError($this->translator->trans('errors.forbidden'), 403);
            }
        }

        $posts = $this->posts->findBy(['thread_id' => $threadId], ['id' => 'ASC']);
        return $this->jsonResponse(PostResource::collection($posts));
    }

    public function show(Psr7Request $request, int $id): Psr7Response
    {
        $post = $this->posts->find($id);
        if (!$post instanceof Post) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }

        $currentUserId = $this->currentUserId($request) ?? 0;
        if (class_exists(\App\Core\Container::class) && \App\Core\Container::getInstance()->has(\App\Application\Contracts\ContentAccessConstraintInterface::class)) {
            $contentAccess = \App\Core\Container::getInstance()->get(\App\Application\Contracts\ContentAccessConstraintInterface::class);
            if (!$contentAccess->canAccessThread($currentUserId, (int)$post->thread_id)) {
                return $this->jsonError($this->translator->trans('errors.forbidden'), 403);
            }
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
        if ($userId > 0 && !$this->authorization->allows($userId, \App\Domain\Enums\SystemCapability::POST_CREATE)) {
            return $this->jsonError($this->translator->trans('errors.forbidden'), 403);
        }

        if (!$content) {
            return $this->jsonError($this->translator->trans('validation.required', ['field' => __('validation.fields.content')]), 422);
        }

        $thread = $this->threads->find($threadId);
        if (!$thread instanceof Thread) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }

        if (!empty($thread->is_locked) && !$this->authorization->allows($userId, \App\Domain\Enums\SystemCapability::THREAD_MANAGE)) {
            return $this->jsonError($this->translator->trans('errors.thread_locked'), 403);
        }

        if (!empty($thread->is_private)) {
            $participantIds = [];
            if (!empty($thread->participants)) {
                $decoded = json_decode((string)$thread->participants, true);
                if (is_array($decoded)) {
                    $participantIds = array_map('intval', $decoded);
                }
            }
            if ($thread->user_id !== $userId && !in_array($userId, $participantIds, true) && !$this->authorization->allows($userId, \App\Domain\Enums\SystemCapability::THREAD_MANAGE)) {
                return $this->jsonError($this->translator->trans('errors.forbidden'), 403);
            }
        }

        $post = new Post();
        $post->thread_id = $threadId;
        $post->user_id = $userId;
        $post->content = XssFilter::cleanHtml($content);
        $post->content_format = (string)($body['content_format'] ?? 'markdown_v1');
        $post->created_at = date('Y-m-d H:i:s');
        $post->updated_at = date('Y-m-d H:i:s');
        $this->posts->save($post);

        if (function_exists('app')) {
            $notificationService = app()->has(\App\Services\FollowerNotificationService::class) ? app(\App\Services\FollowerNotificationService::class) : new \App\Services\FollowerNotificationService();
            $notificationService->notifyFollowersAboutPost((int)$post->user_id, (int)$post->thread_id, (int)$post->id);
        }

        return $this->jsonResponse([
            'message' => $this->translator->trans('messages.post_created'),
            'data' => PostResource::toArray($post),
        ], 201);
    }

    public function update(Psr7Request $request, int $id): Psr7Response
    {
        $post = $this->posts->find($id);
        if (!$post instanceof Post) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }

        $currentUserId = $this->authenticatedUserId($request);
        if ($post->user_id !== $currentUserId && !$this->authorization->allows($currentUserId, \App\Domain\Enums\SystemCapability::POST_EDIT_ANY)) {
            return $this->jsonError($this->translator->trans('errors.forbidden'), 403);
        }

        $body = json_decode((string)$request->getBody(), true) ?? [];
        if (!is_array($body)) {
            $parsed = $request->getParsedBody();
            $body = is_array($parsed) ? $parsed : [];
        }

        if (isset($body['content'])) {
            $newContent = XssFilter::cleanHtml(trim((string)$body['content']));
            if ($newContent !== $post->content) {
                $format = (string)($body['content_format'] ?? 'markdown_v1');
                $revision = new PostRevision();
                $revision->post_id = (int)$post->id;
                $revision->user_id = $currentUserId;
                $revision->old_content = $post->content;
                $revision->new_content = $newContent;
                $revision->content_format = $format;
                $revision->edit_reason = isset($body['reason']) ? trim((string)$body['reason']) : (isset($body['edit_reason']) ? trim((string)$body['edit_reason']) : null);
                $revision->created_at = date('Y-m-d H:i:s');
                $this->revisions->save($revision);

                $post->content = $newContent;
                $post->content_format = $format;
            }
        }
        $post->updated_at = date('Y-m-d H:i:s');
        $this->posts->save($post);

        return $this->jsonResponse(PostResource::toArray($post));
    }

    public function revisions(Psr7Request $request, int $id): Psr7Response
    {
        $post = $this->posts->find($id);
        if (!$post instanceof Post) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }

        $currentUserId = $this->currentUserId($request) ?? 0;
        if (class_exists(\App\Core\Container::class) && \App\Core\Container::getInstance()->has(\App\Application\Contracts\ContentAccessConstraintInterface::class)) {
            $contentAccess = \App\Core\Container::getInstance()->get(\App\Application\Contracts\ContentAccessConstraintInterface::class);
            if (!$contentAccess->canAccessThread($currentUserId, (int)$post->thread_id)) {
                return $this->jsonError($this->translator->trans('errors.forbidden'), 403);
            }
        }

        $revisions = $this->revisions->findByPost($id);
        $data = array_map(static function (PostRevision $r): array {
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
        $revision = $this->revisions->find($revId);
        if (!$revision instanceof PostRevision || $revision->post_id !== $id) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }

        $currentUserId = $this->currentUserId($request) ?? 0;
        if (class_exists(\App\Core\Container::class) && \App\Core\Container::getInstance()->has(\App\Application\Contracts\ContentAccessConstraintInterface::class)) {
            $contentAccess = \App\Core\Container::getInstance()->get(\App\Application\Contracts\ContentAccessConstraintInterface::class);
            $post = $this->posts->find($id);
            if ($post instanceof Post && !$contentAccess->canAccessThread($currentUserId, (int)$post->thread_id)) {
                return $this->jsonError($this->translator->trans('errors.forbidden'), 403);
            }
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
        $post = $this->posts->find($id);
        if (!$post instanceof Post) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }

        $currentUserId = $this->authenticatedUserId($request);
        if ($post->user_id !== $currentUserId && !$this->authorization->allows($currentUserId, \App\Domain\Enums\SystemCapability::POST_DELETE_ANY)) {
            return $this->jsonError($this->translator->trans('errors.forbidden'), 403);
        }

        $this->posts->delete($post);
        return $this->jsonResponse(['message' => $this->translator->trans('messages.deleted_successfully')]);
    }
}
