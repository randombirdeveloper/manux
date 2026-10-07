<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\HTTP\Controllers;

use App\Exceptions\OptimisticLockException;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Plugins\BlogPlugin\Application\Services\BlogCommentService;
use App\Plugins\BlogPlugin\Application\Services\BlogMediaService;
use App\Plugins\BlogPlugin\Application\Services\BlogPostService;
use App\Plugins\BlogPlugin\Application\Services\BlogSettingsService;
use App\Plugins\BlogPlugin\Application\Services\BlogTagService;
use App\Plugins\BlogPlugin\Domain\Enums\BlogMediaRole;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRevisionRepositoryInterface;
use App\View\Editor\MarkdownEditorFormatter;
use Throwable;

class BlogApiController
{
    public function __construct(
        private readonly BlogPostService $postService,
        private readonly BlogPostRepositoryInterface $postRepo,
        private readonly BlogPostRevisionRepositoryInterface $revisionRepo,
        private readonly BlogTagService $tagService,
        private readonly BlogCommentService $commentService,
        private readonly BlogMediaService $mediaService,
        private readonly BlogSettingsService $settingsService,
        private readonly MarkdownEditorFormatter $markdownFormatter
    ) {
    }

    public function autoSave(Psr7Request $request): Psr7Response
    {
        $user = $_SESSION['user'] ?? null;
        if ($user === null) {
            return $this->json(['error' => __('auth.unauthorized')], 401);
        }

        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $body = (array)($request->getParsedBody() ?? []);
        $postId = isset($body['post_id']) && (int)$body['post_id'] > 0 ? (int)$body['post_id'] : null;

        $tagsInput = (string)($body['tags'] ?? '');
        $tagEntities = $this->tagService->parseAndSync($tagsInput, $tenantId);
        $tagIds = array_map(fn ($t) => $t->getId(), $tagEntities);

        if ($postId !== null) {
            $existingPost = $this->postRepo->findById($postId);
            if ($existingPost === null || $existingPost->getTenantId() !== $tenantId) {
                return $this->json(['error' => __('blog.errors.post_not_found')], 404);
            }
            $isModerator = in_array((int)($user['role_id'] ?? 0), [1, 3], true);
            if ($existingPost->getAuthorId() !== (int)$user['id'] && !$isModerator) {
                return $this->json(['error' => __('auth.forbidden')], 403);
            }
        }

        $data = [
            'title' => (string)($body['title'] ?? ''),
            'content' => (string)($body['content'] ?? ''),
            'excerpt' => (string)($body['excerpt'] ?? ''),
            'cover_image_path' => !empty($body['cover_image_path']) ? (string)$body['cover_image_path'] : null,
            'category_ids' => isset($body['category_ids']) && is_array($body['category_ids']) ? array_map('intval', $body['category_ids']) : [],
            'tag_ids' => $tagIds,
            'version' => isset($body['version']) ? (int)$body['version'] : null,
        ];
        if (array_key_exists('is_ai_generated', $body)) {
            $data['is_ai_generated'] = !empty($body['is_ai_generated']);
        }

        try {
            if ($postId === null) {
                $post = $this->postService->createPost($data, (int)$user['id'], $tenantId);
                $rev = $post->getCurrentRevision();
                return $this->json([
                    'success' => true,
                    'post_id' => $post->getId(),
                    'revision_id' => $rev ? $rev->getId() : $post->getCurrentRevisionId(),
                    'version' => $rev ? $rev->getVersion() : 1,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }

            $rev = $this->postService->updateDraft($postId, $data, (int)$user['id'], $tenantId);
            return $this->json([
                'success' => true,
                'post_id' => $postId,
                'revision_id' => $rev->getId(),
                'version' => $rev->getVersion(),
                'updated_at' => $rev->getUpdatedAt(),
            ]);
        } catch (OptimisticLockException $e) {
            return $this->json([
                'error' => __('blog.errors.concurrency_conflict'),
                'code' => 'CONFLICT',
            ], 409);
        } catch (Throwable $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }
    }

    public function preview(Psr7Request $request): Psr7Response
    {
        $body = $request->getParsedBody();
        $content = (string)($body['content'] ?? '');
        $html = $this->markdownFormatter->render($content);

        return $this->json(['html' => $html]);
    }

    public function uploadMedia(Psr7Request $request): Psr7Response
    {
        $user = $_SESSION['user'] ?? null;
        if ($user === null) {
            return $this->json(['error' => __('auth.unauthorized')], 401);
        }

        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $files = $request->getUploadedFiles();

        if (empty($files['file']) && empty($_FILES['file'])) {
            return $this->json(['error' => __('blog.media.no_file_uploaded')], 400);
        }

        $fileArray = $_FILES['file'] ?? [];

        try {
            $role = isset($_POST['role']) && $_POST['role'] === 'cover' ? BlogMediaRole::COVER : BlogMediaRole::INLINE;
            $media = $this->mediaService->upload($fileArray, (int)$user['id'], $tenantId, $role);
            $url = function_exists('route') ? route('blog.media', ['id' => $media->getId()]) : '/blog/media/' . $media->getId();

            return $this->json([
                'success' => true,
                'media_id' => $media->getId(),
                'url' => $url,
                'filename' => $media->getFilename(),
            ]);
        } catch (Throwable $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }
    }

    public function addComment(Psr7Request $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $id = (int)($request->getAttribute('id') ?? ($request->getQueryParams()['id'] ?? 0));
        $body = (array)($request->getParsedBody() ?? []);

        $commentsEnabled = (bool)$this->settingsService->get('comments_enabled', true, $tenantId);
        if (!$commentsEnabled) {
            return $this->json(['error' => __('blog.comments.disabled')], 403);
        }

        $user = $_SESSION['user'] ?? null;
        $userId = $user ? (int)$user['id'] : null;

        if ($userId === null) {
            $guestAllowed = (bool)$this->settingsService->get('guest_comments', true, $tenantId);
            if (!$guestAllowed) {
                return $this->json(['error' => __('blog.comments.guests_not_allowed')], 403);
            }
        }

        $autoApprove = (bool)$this->settingsService->get('auto_approve_comments', false, $tenantId) || ($userId !== null);
        $ip = (string)($request->getServerParams()['REMOTE_ADDR'] ?? '127.0.0.1');
        $userAgent = (string)($request->getServerParams()['HTTP_USER_AGENT'] ?? '');

        try {
            $comment = $this->commentService->addComment($id, $body, $userId, $ip, $userAgent, $tenantId, $autoApprove);
            return $this->json([
                'success' => true,
                'message' => $autoApprove ? __('blog.comments.added_success') : __('blog.comments.pending_moderation'),
                'comment' => $comment->toPublicArray(),
            ]);
        } catch (Throwable $e) {
            $errorMessage = function_exists('__') ? __($e->getMessage()) : $e->getMessage();
            return $this->json(['error' => $errorMessage], 400);
        }
    }

    private function json(array $data, int $status = 200): Psr7Response
    {
        return new Psr7Response($status, [
            'Content-Type' => 'application/json; charset=utf-8',
        ], json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}');
    }
}
