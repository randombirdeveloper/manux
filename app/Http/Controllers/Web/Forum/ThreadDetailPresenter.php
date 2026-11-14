<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Forum;

use App\Cqrs\CommandBus;
use App\Cqrs\Commands\RecordThreadViewCommand;
use App\Domain\Entities\Thread;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\View\PageBuilder\PageBuilderRenderer;
use App\View\PageBuilder\PageType;
use App\View\TemplateEngine;

class ThreadDetailPresenter
{
    private readonly ThreadPostViewAssembler $postAssembler;
    private readonly ThreadDetailAccessHelper $accessHelper;

    public function __construct(
        private readonly ThreadRepositoryInterface $threads,
        private readonly Translator $translator,
        private readonly TemplateEngine $view,
        private readonly CommandBus $commandBus,
        private readonly PageBuilderRenderer $renderer,
        private readonly ThreadDetailDependencies $deps = new ThreadDetailDependencies(),
        ThreadPostViewAssembler $postAssembler = new ThreadPostViewAssembler(),
        ThreadDetailAccessHelper $accessHelper = new ThreadDetailAccessHelper()
    ) {
        $this->postAssembler = $postAssembler;
        $this->accessHelper = $accessHelper;
    }

    public function show(Psr7Request $request, string|int|null $slug = null, ?int $id = null): Psr7Response
    {
        $rawParam = (string)($request->getAttribute('slug') ?? $request->getAttribute('id') ?? $slug ?? $id ?? '');
        $thread = $this->accessHelper->findActiveThread($this->threads, $rawParam);

        if (!$thread instanceof Thread || $thread->deleted_at !== null) {
            return $this->notFoundResponse();
        }

        $id = (int)$thread->id;

        $currentTenantId = (int)$request->getAttribute('tenant_id', 0);
        if ($currentTenantId > 0 && $thread->tenant_id !== null && (int)$thread->tenant_id > 0 && (int)$thread->tenant_id !== $currentTenantId) {
            return $this->notFoundResponse();
        }

        $currentUserId = current_user_id() ?? 0;
        if (!$this->accessHelper->canAccessPrivateThread($thread, $this->deps->authorization, $currentUserId)) {
            $html = $this->view->render('errors/content-missing', [
                'title' => $this->translator->trans('errors.forbidden'),
                'message' => $this->translator->trans('auth.forbidden'),
                'contentType' => 'thread',
                'pageTitle' => $this->translator->trans('errors.forbidden'),
            ], 'layouts/main');
            return new Psr7Response(403, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $denialResponse = $this->accessHelper->resolveContentDenialResponse($currentUserId, $id, $thread, $this->view);
        if ($denialResponse instanceof Psr7Response) {
            return $denialResponse;
        }

        [$canonicalUrl, $isHtmxPartial, $redirectResponse] = $this->accessHelper->resolveCanonicalRedirect($request, $thread);
        if ($redirectResponse instanceof Psr7Response) {
            return $redirectResponse;
        }

        $thread = $this->commandBus->dispatch(new RecordThreadViewCommand($id, $thread));
        if (!$thread instanceof Thread) {
            return $this->notFoundResponse();
        }

        return $this->renderDetail($request, $thread, $canonicalUrl, $isHtmxPartial);
    }

    private function renderDetail(Psr7Request $request, Thread $thread, string $canonicalUrl, bool $isHtmxPartial): Psr7Response
    {
        $id = (int)$thread->id;
        $params = $request->getQueryParams();
        $perPage = $this->resolvePerPage();
        $totalPosts = $this->deps->posts?->count(['thread_id' => $id]) ?? 0;
        $totalPages = max(1, (int)ceil($totalPosts / $perPage));

        $aroundId = isset($params['around']) ? (int)$params['around'] : 0;
        if ($aroundId > 0) {
            $priorPosts = $this->deps->posts?->count(['thread_id' => $id, 'id' => ['<' => $aroundId]]) ?? 0;
            $page = max(1, (int)floor($priorPosts / $perPage) + 1);
        } else {
            $page = max(1, (int)($params['page'] ?? 1));
        }

        $offset = ($page - 1) * $perPage;
        if ($page > $totalPages && $totalPosts > 0) {
            return new Psr7Response(302, ['Location' => $canonicalUrl . '?page=' . $totalPages], '');
        }

        $contextData = $this->buildContextData($request, $thread, $id, $page, $perPage, $offset, $totalPosts, $totalPages, $aroundId);
        $html = $isHtmxPartial
            ? $this->view->render('threads/show', $contextData, null)
            : $this->renderer->renderPageType(PageType::THREAD_DETAIL, $contextData);

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    private function buildContextData(
        Psr7Request $request,
        Thread $thread,
        int $id,
        int $page,
        int $perPage,
        int $offset,
        int $totalPosts,
        int $totalPages,
        int $aroundId = 0
    ): array {
        $posts = $this->deps->posts?->findBy(['thread_id' => $id], ['id' => 'ASC'], $perPage, $offset) ?? [];
        $userId = current_user_id();
        $tenantId = (int)$request->getAttribute('tenant_id', 1);
        $tenantIdStr = (string)$request->getAttribute('tenant_id', 'default');
        $category = $this->deps->categories?->find((int)$thread->category_id);

        $lastReadPostId = $this->trackReadPosition($userId, $id, $tenantIdStr, $posts);
        $postIds = array_map(static fn (object $p): int => (int)($p->id ?? 0), $posts);
        $reactionsMap = $this->deps->reactions?->summariesForPosts($tenantId, $postIds, $userId > 0 ? $userId : null) ?? [];

        $authorsMap = $this->postAssembler->buildAuthorsMap($this->deps->users, $posts, (int)$thread->user_id);
        $this->postAssembler->enrichThreadAuthor($thread, $authorsMap);

        $anonFallback = $this->translator->trans('threads.anonymous_author');
        $postViews = $this->postAssembler->buildPostViews($posts, $authorsMap, $id, $anonFallback);
        [$solutionPost, $solutionJumpUrl] = $this->postAssembler->buildSolutionPost(
            $this->deps->posts,
            $this->deps->settings,
            $this->deps->users,
            $authorsMap,
            $thread,
            $perPage,
            $anonFallback
        );

        [$postbitOrientation, $postbitConfig, $themeName] = $this->accessHelper->resolvePostbitCustomization(
            $this->view,
            $this->deps->userPreferences,
            $userId,
            $tenantIdStr
        );

        $aiDefault = $this->deps->aiDefaultEnabled ?? (bool)config('ai.enabled', false);
        $aiEnabled = $this->deps->settings !== null ? (bool)$this->deps->settings->getSetting('ai_enabled', $aiDefault) : $aiDefault;
        $threadUrl = function_exists('thread_url') ? thread_url($thread) : route('threads.show', ['id' => $id]);
        $jumpToUnreadUrl = $this->postAssembler->resolveJumpToUnreadUrl(
            $this->deps->posts,
            $this->deps->settings,
            $userId,
            $this->deps->readPositions !== null,
            $id,
            $lastReadPostId,
            $totalPosts,
            $perPage,
            $threadUrl
        );

        return [
            'thread' => $thread,
            'category' => $category,
            'posts' => $postViews,
            'solutionPost' => $solutionPost,
            'solutionJumpUrl' => $solutionJumpUrl,
            'postbitOrientation' => $postbitOrientation,
            'postbitConfig' => $postbitConfig,
            'postbitPreferenceKey' => 'postbit:' . $tenantIdStr . ':' . $themeName . ':' . ($userId ?? 0),
            'isThreadDetail' => true,
            'totalReplies' => max(0, $totalPosts - 1),
            'reactions' => $reactionsMap,
            'aiSummary' => $this->deps->aiSummaries?->findByThreadId($id),
            'aiEnabled' => $aiEnabled,
            'title' => localized_value((string)$thread->title),
            'threadUrl' => $threadUrl,
            'lastReadPostId' => $lastReadPostId,
            'jumpToUnreadUrl' => $jumpToUnreadUrl,
            'replyAvailability' => $this->accessHelper->resolveReplyAvailability($thread, $userId, $this->deps->authorization, $this->translator, $solutionPost, $threadUrl),
            'postsPermissions' => $this->accessHelper->resolvePostsPermissions($userId, $this->deps->authorization),
            'pagination' => [
                'page' => $page,
                'perPage' => $perPage,
                'total' => $totalPosts,
                'totalPages' => $totalPages,
                'offset' => $offset,
                'around' => $aroundId > 0 ? $aroundId : null,
                'firstPostId' => !empty($posts) ? (int)($posts[0]->id ?? 0) : null,
                'lastPostId' => !empty($posts) ? (int)(end($posts)->id ?? 0) : null,
            ],
        ];
    }

    private function resolvePerPage(): int
    {
        if ($this->deps->settings !== null) {
            $configured = $this->deps->settings->get('threads_per_page');
            if (is_numeric($configured) && (int)$configured > 0) {
                return (int)$configured;
            }
        }
        return 20;
    }

    private function trackReadPosition(?int $userId, int $threadId, string $tenantIdStr, array $posts): ?int
    {
        if ($userId === null || $userId <= 0 || $this->deps->readPositions === null) {
            return null;
        }

        $lastReadPostId = $this->deps->readPositions->getReadPosition($userId, $threadId, $tenantIdStr);
        $maxPostIdOnPage = 0;
        foreach ($posts as $p) {
            $pId = (int)($p->id ?? 0);
            if ($pId > $maxPostIdOnPage) {
                $maxPostIdOnPage = $pId;
            }
        }

        if ($maxPostIdOnPage > 0) {
            $this->deps->readPositions->setReadPosition($userId, $threadId, $maxPostIdOnPage, $tenantIdStr);
        }

        return $lastReadPostId;
    }

    private function notFoundResponse(?string $title = null, ?string $message = null): Psr7Response
    {
        $resolvedTitle = $title ?? $this->translator->trans('messages.thread_missing_title');
        $resolvedMessage = $message ?? $this->translator->trans('messages.thread_missing_desc');

        $html = $this->view->render('errors/content-missing', [
            'title' => $resolvedTitle,
            'message' => $resolvedMessage,
            'contentType' => 'thread',
            'pageTitle' => $resolvedTitle,
        ], 'layouts/main');

        return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
