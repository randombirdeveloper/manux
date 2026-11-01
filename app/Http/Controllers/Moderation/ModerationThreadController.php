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
use App\Domain\Repositories\ThreadAdultContentRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\ModerationResponder;
use App\I18n\Translator;
use App\Security\AuditLoggerInterface;

final class ModerationThreadController extends AbstractModerationController
{
    public function __construct(
        ModerationResponder $responder,
        Translator $translator,
        private readonly ThreadRepositoryInterface $threads,
        private readonly ModerationPermissionService $permissions,
        private readonly ?CategoryRepositoryInterface $categories = null,
        private readonly ?PostRepositoryInterface $posts = null,
        private readonly ?PostRevisionRepositoryInterface $revisions = null,
        private readonly ?ThreadAdultContentRepositoryInterface $adultRepo = null,
        private readonly ?ThreadPrefixRepositoryInterface $prefixes = null,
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
            return $this->render('moderation/threads/index', [
                'activeRoute' => 'moderation.threads',
                'pageTitle' => $this->trans('moderation.threads'),
                'threads' => [],
                'categories' => [],
                'prefixes' => [],
                'filters' => $queryParams,
            ]);
        }

        $allCategories = $this->categories?->findAll() ?? [];
        $moderatedCategories = array_filter($allCategories, static fn (Category $c): bool => in_array((int)$c->id, $allowedCategoryIds, true));

        $criteria = [];
        $filterCategoryId = isset($queryParams['category_id']) && (int)$queryParams['category_id'] > 0 ? (int)$queryParams['category_id'] : null;
        if ($filterCategoryId !== null && in_array($filterCategoryId, $allowedCategoryIds, true)) {
            $criteria['category_id'] = $filterCategoryId;
        }

        $filterStatus = $queryParams['status'] ?? 'active';
        if ($filterStatus === 'active') {
            $criteria['deleted_at'] = null;
        }

        $threads = $this->threads->findBy($criteria, ['id' => 'DESC'], 100);

        if ($filterCategoryId === null && !$this->permissions->hasGlobalScope($userId)) {
            $threads = array_filter($threads, static fn (Thread $t): bool => in_array((int)$t->category_id, $allowedCategoryIds, true));
        }

        if ($filterStatus === 'soft_deleted') {
            $threads = array_filter($threads, static fn (Thread $t): bool => $t->deleted_at !== null && $t->deleted_at !== '');
        }

        $allPrefixes = $this->prefixes?->findAll() ?? [];

        return $this->render('moderation/threads/index', [
            'activeRoute' => 'moderation.threads',
            'pageTitle' => $this->trans('moderation.threads'),
            'threads' => array_values($threads),
            'categories' => $moderatedCategories,
            'prefixes' => $allPrefixes,
            'filters' => $queryParams,
        ]);
    }

    public function edit(Psr7Request $request): Psr7Response
    {
        $userId = $this->getAuthenticatedUserId($request);
        $threadId = (int)$this->getRouteParam($request, 'id', 0);

        $thread = $this->threads->find($threadId);
        if (!$thread instanceof Thread) {
            $this->flashError($this->trans('messages.not_found'));
            return $this->redirectRoute('moderation.threads');
        }

        if (!$this->permissions->canEditThread($userId, $threadId)) {
            $this->flashError($this->trans('moderation.access_denied'));
            return $this->redirectRoute('moderation.threads');
        }

        $categories = $this->categories?->findAll() ?? [];
        $prefixes = $this->prefixes?->findAll() ?? [];
        $adultContent = $this->adultRepo?->findByThread($threadId);

        return $this->render('moderation/threads/edit', [
            'activeRoute' => 'moderation.threads',
            'pageTitle' => $this->trans('moderation.edit_thread'),
            'thread' => $thread,
            'categories' => $categories,
            'prefixes' => $prefixes,
            'adultContent' => $adultContent,
        ]);
    }

    public function update(Psr7Request $request): Psr7Response
    {
        $userId = $this->getAuthenticatedUserId($request);
        $threadId = (int)$this->getRouteParam($request, 'id', 0);

        $thread = $this->threads->find($threadId);
        if (!$thread instanceof Thread) {
            $this->flashError($this->trans('messages.not_found'));
            return $this->redirectRoute('moderation.threads');
        }

        if (!$this->permissions->canEditThread($userId, $threadId)) {
            $this->flashError($this->trans('moderation.access_denied'));
            return $this->redirectRoute('moderation.threads');
        }

        $body = $this->getRequestBody($request);
        $err = $this->mutationHandler()->update($thread, $userId, $body);
        if ($err !== null) {
            $this->flashError($err);
            return $this->redirectRoute('moderation.threads.edit', ['id' => $threadId]);
        }

        $this->flashSuccess($this->trans('moderation.action_success'));
        return $this->redirectRoute('moderation.threads');
    }

    public function move(Psr7Request $request): Psr7Response
    {
        $userId = $this->getAuthenticatedUserId($request);
        $threadId = (int)$this->getRouteParam($request, 'id', 0);

        $thread = $this->threads->find($threadId);
        if (!$thread instanceof Thread) {
            $this->flashError($this->trans('messages.not_found'));
            return $this->redirectRoute('moderation.threads');
        }

        $body = $this->getRequestBody($request);
        $targetCategoryId = (int)($body['target_category_id'] ?? 0);
        $prefixId = isset($body['prefix_id']) && (int)$body['prefix_id'] > 0 ? (int)$body['prefix_id'] : null;

        if (!$this->permissions->canMoveThread($userId, (int)$thread->category_id, $targetCategoryId)) {
            $this->flashError($this->trans('moderation.access_denied'));
            return $this->redirectRoute('moderation.threads');
        }

        if ($prefixId !== null && !$this->permissions->isPrefixValidForCategory($prefixId, $targetCategoryId)) {
            $this->flashError($this->trans('moderation.invalid_prefix_for_category'));
            return $this->redirectRoute('moderation.threads.edit', ['id' => $threadId]);
        }

        $oldCategoryId = (int)$thread->category_id;
        $thread->category_id = $targetCategoryId;
        $thread->prefix_id = $prefixId;
        $thread->updated_at = date('Y-m-d H:i:s');
        $this->threads->save($thread);

        $this->audit?->log('moderation.thread_moved', $userId, [
            'thread_id' => $threadId,
            'source_category_id' => $oldCategoryId,
            'target_category_id' => $targetCategoryId,
            'prefix_id' => $prefixId,
        ]);

        $this->flashSuccess($this->trans('moderation.action_success'));
        return $this->redirectRoute('moderation.threads');
    }

    public function delete(Psr7Request $request): Psr7Response
    {
        $userId = $this->getAuthenticatedUserId($request);
        $threadId = (int)$this->getRouteParam($request, 'id', 0);

        $thread = $this->threads->find($threadId);
        if (!$thread instanceof Thread) {
            $this->flashError($this->trans('messages.not_found'));
            return $this->redirectRoute('moderation.threads');
        }

        if (!$this->permissions->canDeleteThread($userId, $threadId)) {
            $this->flashError($this->trans('moderation.access_denied'));
            return $this->redirectRoute('moderation.threads');
        }

        $thread->deleted_at = date('Y-m-d H:i:s');
        $this->threads->save($thread);

        $this->audit?->log('moderation.thread_deleted', $userId, [
            'thread_id' => $threadId,
            'category_id' => $thread->category_id,
        ]);

        $this->flashSuccess($this->trans('moderation.action_success'));
        return $this->redirectRoute('moderation.threads');
    }

    public function restore(Psr7Request $request): Psr7Response
    {
        $userId = $this->getAuthenticatedUserId($request);
        $threadId = (int)$this->getRouteParam($request, 'id', 0);

        $thread = $this->threads->find($threadId);
        if (!$thread instanceof Thread) {
            $this->flashError($this->trans('messages.not_found'));
            return $this->redirectRoute('moderation.threads');
        }

        if (!$this->permissions->canDeleteThread($userId, $threadId)) {
            $this->flashError($this->trans('moderation.access_denied'));
            return $this->redirectRoute('moderation.threads');
        }

        $thread->deleted_at = null;
        $this->threads->save($thread);

        $this->audit?->log('moderation.thread_restored', $userId, [
            'thread_id' => $threadId,
            'category_id' => $thread->category_id,
        ]);

        $this->flashSuccess($this->trans('moderation.action_success'));
        return $this->redirectRoute('moderation.threads');
    }

    public function batch(Psr7Request $request): Psr7Response
    {
        $userId = $this->getAuthenticatedUserId($request);
        $body = $this->getRequestBody($request);

        $action = (string)($body['action'] ?? '');
        $threadIds = array_filter(array_map('intval', (array)($body['thread_ids'] ?? [])), static fn (int $id): bool => $id > 0);

        if (empty($threadIds)) {
            $this->flashError($this->trans('moderation.no_selection'));
            return $this->redirectRoute('moderation.threads');
        }

        $err = $this->mutationHandler()->batch($userId, $action, $threadIds);
        if ($err !== null) {
            $this->flashError($err);
            return $this->redirectRoute('moderation.threads');
        }

        $this->flashSuccess($this->trans('moderation.action_success'));
        return $this->redirectRoute('moderation.threads');
    }

    private function mutationHandler(): ModerationThreadMutationHandler
    {
        return new ModerationThreadMutationHandler(
            $this->threads,
            $this->permissions,
            $this->translator,
            $this->posts,
            $this->revisions,
            $this->adultRepo,
            $this->audit
        );
    }
}
