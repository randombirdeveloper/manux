<?php

declare(strict_types=1);

namespace App\Http\Controllers\Moderation;

use App\Application\Moderation\ModerationPermissionService;
use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\PostRevision;
use App\Domain\Entities\Thread;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRevisionRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\ModerationResponder;
use App\I18n\Translator;
use App\Security\AuditLoggerInterface;

final class ModerationPostController extends AbstractModerationController
{
    public function __construct(
        ModerationResponder $responder,
        Translator $translator,
        private readonly ModerationPermissionService $permissions,
        private readonly PostRepositoryInterface $posts,
        private readonly ?ThreadRepositoryInterface $threads = null,
        private readonly ?CategoryRepositoryInterface $categories = null,
        private readonly ?PostRevisionRepositoryInterface $revisions = null,
        private readonly ?AuditLoggerInterface $audit = null
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $userId = $this->getAuthenticatedUserId($request);
        $queryParams = $request->getQueryParams();

        $allowedCategoryIds = $this->permissions->getModeratedCategoryIds($userId);
        if (empty($allowedCategoryIds)) {
            return $this->render('moderation/posts/index', [
                'activeRoute' => 'moderation.posts',
                'pageTitle' => $this->trans('moderation.posts'),
                'posts' => [],
                'categories' => [],
                'filters' => $queryParams,
            ]);
        }

        $allCategories = $this->categories?->findAll() ?? [];
        $moderatedCategories = array_filter($allCategories, static fn (Category $c): bool => in_array((int)$c->id, $allowedCategoryIds, true));

        $criteria = [];
        $filterStatus = $queryParams['status'] ?? 'active';
        if ($filterStatus === 'active') {
            $criteria['deleted_at'] = null;
        }

        $posts = $this->posts->findBy($criteria, ['id' => 'DESC'], 100);

        if (!$this->permissions->hasGlobalScope($userId)) {
            $threadIds = [];
            foreach ($posts as $p) {
                $thId = (int)$p->thread_id;
                if ($thId > 0) {
                    $threadIds[] = $thId;
                }
            }
            $threadIds = array_values(array_unique($threadIds));
            $threadsById = [];
            if (!empty($threadIds) && $this->threads !== null) {
                $foundThreads = $this->threads->findBy(['id' => $threadIds]);
                foreach ($foundThreads as $th) {
                    if ($th instanceof Thread) {
                        $threadsById[(int)$th->id] = $th;
                    }
                }
            }
            $posts = array_filter($posts, static function (Post $p) use ($allowedCategoryIds, $threadsById): bool {
                $thread = $threadsById[(int)$p->thread_id] ?? null;
                return $thread instanceof Thread && in_array((int)$thread->category_id, $allowedCategoryIds, true);
            });
        }

        if ($filterStatus === 'soft_deleted') {
            $posts = array_filter($posts, static fn (Post $p): bool => $p->deleted_at !== null && $p->deleted_at !== '');
        }

        return $this->render('moderation/posts/index', [
            'activeRoute' => 'moderation.posts',
            'pageTitle' => $this->trans('moderation.posts'),
            'posts' => array_values($posts),
            'categories' => $moderatedCategories,
            'filters' => $queryParams,
        ]);
    }

    public function edit(Psr7Request $request): Psr7Response
    {
        $userId = $this->getAuthenticatedUserId($request);
        $postId = (int)$this->getRouteParam($request, 'id', 0);

        $post = $this->posts->find($postId);
        if (!$post instanceof Post) {
            $this->flashError($this->trans('messages.not_found'));
            return $this->redirectRoute('moderation.posts');
        }

        if (!$this->permissions->canEditPost($userId, $postId)) {
            $this->flashError($this->trans('moderation.access_denied'));
            return $this->redirectRoute('moderation.posts');
        }

        $thread = $this->threads?->find((int)$post->thread_id);

        return $this->render('moderation/posts/edit', [
            'activeRoute' => 'moderation.posts',
            'pageTitle' => $this->trans('moderation.edit_post'),
            'post' => $post,
            'thread' => $thread,
        ]);
    }

    public function update(Psr7Request $request): Psr7Response
    {
        $userId = $this->getAuthenticatedUserId($request);
        $postId = (int)$this->getRouteParam($request, 'id', 0);

        $post = $this->posts->find($postId);
        if (!$post instanceof Post) {
            $this->flashError($this->trans('messages.not_found'));
            return $this->redirectRoute('moderation.posts');
        }

        if (!$this->permissions->canEditPost($userId, $postId)) {
            $this->flashError($this->trans('moderation.access_denied'));
            return $this->redirectRoute('moderation.posts');
        }

        $body = $this->getRequestBody($request);
        $content = trim((string)($body['content'] ?? ''));
        $reason = trim((string)($body['edit_reason'] ?? $this->trans('moderation.moderator_edit')));

        if ($content === '') {
            $this->flashError($this->trans('validation.required', ['attribute' => 'content']));
            return $this->redirectRoute('moderation.posts.edit', ['id' => $postId]);
        }

        $oldContent = $post->content;
        $post->content = $content;
        $post->content_format = 'markdown_v1';
        $post->updated_at = date('Y-m-d H:i:s');
        $this->posts->save($post);

        $revision = new PostRevision();
        $revision->post_id = $postId;
        $revision->user_id = $userId;
        $revision->old_content = $oldContent;
        $revision->new_content = $content;
        $revision->content_format = 'markdown_v1';
        $revision->edit_reason = $reason;
        $this->revisions?->save($revision);

        $this->audit?->log('moderation.post_edited', $userId, [
            'post_id' => $postId,
            'thread_id' => $post->thread_id,
            'edit_reason' => $reason,
        ]);

        $this->flashSuccess($this->trans('moderation.action_success'));
        return $this->redirectRoute('moderation.posts');
    }

    public function delete(Psr7Request $request): Psr7Response
    {
        $userId = $this->getAuthenticatedUserId($request);
        $postId = (int)$this->getRouteParam($request, 'id', 0);

        $post = $this->posts->find($postId);
        if (!$post instanceof Post) {
            $this->flashError($this->trans('messages.not_found'));
            return $this->redirectRoute('moderation.posts');
        }

        if (!$this->permissions->canDeletePost($userId, $postId)) {
            $this->flashError($this->trans('moderation.access_denied'));
            return $this->redirectRoute('moderation.posts');
        }

        $post->deleted_at = date('Y-m-d H:i:s');
        $this->posts->save($post);

        $this->audit?->log('moderation.post_deleted', $userId, [
            'post_id' => $postId,
            'thread_id' => $post->thread_id,
        ]);

        $this->flashSuccess($this->trans('moderation.action_success'));
        return $this->redirectRoute('moderation.posts');
    }

    public function restore(Psr7Request $request): Psr7Response
    {
        $userId = $this->getAuthenticatedUserId($request);
        $postId = (int)$this->getRouteParam($request, 'id', 0);

        $post = $this->posts->find($postId);
        if (!$post instanceof Post) {
            $this->flashError($this->trans('messages.not_found'));
            return $this->redirectRoute('moderation.posts');
        }

        if (!$this->permissions->canDeletePost($userId, $postId)) {
            $this->flashError($this->trans('moderation.access_denied'));
            return $this->redirectRoute('moderation.posts');
        }

        $post->deleted_at = null;
        $this->posts->save($post);

        $this->audit?->log('moderation.post_restored', $userId, [
            'post_id' => $postId,
            'thread_id' => $post->thread_id,
        ]);

        $this->flashSuccess($this->trans('moderation.action_success'));
        return $this->redirectRoute('moderation.posts');
    }

    public function batch(Psr7Request $request): Psr7Response
    {
        $userId = $this->getAuthenticatedUserId($request);
        $body = $this->getRequestBody($request);

        $action = (string)($body['action'] ?? '');
        $postIds = array_filter(array_map('intval', (array)($body['post_ids'] ?? [])), static fn (int $id): bool => $id > 0);

        if (empty($postIds)) {
            $this->flashError($this->trans('moderation.no_selection'));
            return $this->redirectRoute('moderation.posts');
        }

        $permAction = ($action === 'restore' || $action === 'delete') ? 'delete_post' : 'edit_post';
        if (!$this->permissions->validateBulkAction($userId, 'post', $postIds, $permAction)) {
            $this->flashError($this->trans('moderation.unauthorized_target'));
            return $this->redirectRoute('moderation.posts');
        }

        $now = date('Y-m-d H:i:s');
        if ($action === 'delete') {
            foreach ($postIds as $pId) {
                $p = $this->posts->find($pId);
                if ($p instanceof Post) {
                    $p->deleted_at = $now;
                    $this->posts->save($p);
                }
            }
            $this->audit?->log('moderation.bulk_posts_deleted', $userId, ['post_ids' => $postIds]);
        } elseif ($action === 'restore') {
            foreach ($postIds as $pId) {
                $p = $this->posts->find($pId);
                if ($p instanceof Post) {
                    $p->deleted_at = null;
                    $this->posts->save($p);
                }
            }
            $this->audit?->log('moderation.bulk_posts_restored', $userId, ['post_ids' => $postIds]);
        }

        $this->flashSuccess($this->trans('moderation.action_success'));
        return $this->redirectRoute('moderation.posts');
    }
}
