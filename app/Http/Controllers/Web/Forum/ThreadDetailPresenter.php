<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Forum;

use App\Application\Contracts\ContentAccessConstraintInterface;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Core\Container;
use App\Cqrs\CommandBus;
use App\Cqrs\Commands\RecordThreadViewCommand;
use App\Domain\Entities\Thread;
use App\Domain\Repositories\ReadPositionRepositoryInterface;
use App\Domain\Repositories\UserRepositoryInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\Engagement\Domain\Repository\PostReactionRepositoryInterface;
use App\Modules\Experience\Domain\Repository\UserThemePreferenceRepositoryInterface;
use App\Modules\Forum\Application\Port\AiSummaryPortInterface;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Services\PostPageResolver;
use App\Services\ThreadSlugService;
use App\Services\ThreadUrlGenerator;
use App\Settings\SettingsSchemaManager;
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
        private readonly ?PostRepositoryInterface $posts,
        private readonly ?CategoryRepositoryInterface $categories,
        private readonly ?ThreadPrefixRepositoryInterface $prefixes,
        private readonly ?AiSummaryPortInterface $aiSummaries,
        private readonly ?PostReactionRepositoryInterface $reactions,
        private readonly ?UserRepositoryInterface $users,
        private readonly ?SettingsSchemaManager $settings,
        private readonly ?bool $aiDefaultEnabled,
        private readonly ?UserThemePreferenceRepositoryInterface $userPreferences,
        private readonly ?ReadPositionRepositoryInterface $readPositions,
        private readonly ?PrincipalAuthorizationInterface $authorization,
        private readonly PageBuilderRenderer $renderer,
        ThreadPostViewAssembler $postAssembler = new ThreadPostViewAssembler(),
        ThreadDetailAccessHelper $accessHelper = new ThreadDetailAccessHelper()
    ) {
        $this->postAssembler = $postAssembler;
        $this->accessHelper = $accessHelper;
    }

    public function show(Psr7Request $request, string|int|null $slug = null, ?int $id = null): Psr7Response
    {
        $rawParam = (string)($request->getAttribute('slug') ?? $request->getAttribute('id') ?? $slug ?? $id ?? '');
        $thread = null;

        $threadId = ThreadSlugService::extractId($rawParam);
        if ($threadId !== null && $threadId > 0) {
            $candidate = $this->threads->find($threadId);
            if ($candidate instanceof Thread && $candidate->deleted_at === null) {
                $thread = $candidate;
            }
        }

        if (!$thread instanceof Thread && $rawParam !== '') {
            $candidate = $this->threads->findBySlug($rawParam);
            if ($candidate instanceof Thread && $candidate->deleted_at === null) {
                $thread = $candidate;
            }
        }

        if (!$thread instanceof Thread && preg_match('/(\d+)/', $rawParam, $matches)) {
            $candidate = $this->threads->find((int)$matches[1]);
            if ($candidate instanceof Thread && $candidate->deleted_at === null) {
                $thread = $candidate;
            }
        }

        if (!$thread instanceof Thread || $thread->deleted_at !== null) {
            return $this->notFoundResponse();
        }

        $id = (int)$thread->id;

        $currentTenantId = (int)$request->getAttribute('tenant_id', 0);
        if ($currentTenantId > 0 && $thread->tenant_id !== null && (int)$thread->tenant_id > 0 && (int)$thread->tenant_id !== $currentTenantId) {
            return $this->notFoundResponse();
        }

        $currentUserId = current_user_id() ?? 0;
        if (!$this->accessHelper->canAccessPrivateThread($thread, $this->authorization, $currentUserId)) {
            $html = $this->view->render('errors/content-missing', [
                'title' => $this->translator->trans('errors.forbidden'),
                'message' => $this->translator->trans('auth.forbidden'),
                'contentType' => 'thread',
                'pageTitle' => $this->translator->trans('errors.forbidden'),
            ], 'layouts/main');
            return new Psr7Response(403, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        if (Container::getInstance()->has(ContentAccessConstraintInterface::class)) {
            $contentAccess = Container::getInstance()->get(ContentAccessConstraintInterface::class);
            $denialReason = $contentAccess->getAccessDenialReason($currentUserId, $id);
            if ($denialReason !== null) {
                $html = $this->view->render('threads/restricted', ['reason' => $denialReason, 'thread' => $thread], 'layouts/main');
                return new Psr7Response(403, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
            }
        }

        $isHistoryRestore = (bool)$request->getAttribute('is_history_restore', false)
            || strtolower($request->getHeaderLine('HX-History-Restore-Request')) === 'true';
        $isBoosted = (bool)$request->getAttribute('is_boosted', false)
            || strtolower($request->getHeaderLine('HX-Boosted')) === 'true'
            || $isHistoryRestore;
        $isHtmxPartial = ((bool)$request->getAttribute('is_htmx', false) || strtolower($request->getHeaderLine('HX-Request')) === 'true') && !$isBoosted;

        $canonicalUrl = ThreadUrlGenerator::url($thread);
        $canonicalPath = (string)parse_url($canonicalUrl, PHP_URL_PATH);
        $requestPath = (string)parse_url((string)$request->getUri(), PHP_URL_PATH);

        if (!$isHtmxPartial && rtrim($requestPath, '/') !== rtrim($canonicalPath, '/')) {
            $queryParams = $request->getQueryParams();
            $targetUrl = $canonicalUrl;
            if (!empty($queryParams)) {
                $separator = str_contains($targetUrl, '?') ? '&' : '?';
                $targetUrl .= $separator . http_build_query($queryParams);
            }
            return new Psr7Response(301, ['Location' => $targetUrl], '');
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
        $page = max(1, (int)($params['page'] ?? 1));
        $perPage = $this->resolvePerPage();
        $offset = ($page - 1) * $perPage;

        $totalPosts = $this->posts?->count(['thread_id' => $id]) ?? 0;
        $totalPages = max(1, (int)ceil($totalPosts / $perPage));
        if ($page > $totalPages && $totalPosts > 0) {
            return new Psr7Response(302, ['Location' => $canonicalUrl . '?page=' . $totalPages], '');
        }

        $contextData = $this->buildContextData($request, $thread, $id, $page, $perPage, $offset, $totalPosts, $totalPages);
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
        int $totalPages
    ): array {
        $posts = $this->posts?->findBy(['thread_id' => $id], ['id' => 'ASC'], $perPage, $offset) ?? [];
        $userId = current_user_id();
        $tenantId = (int)$request->getAttribute('tenant_id', 1);
        $tenantIdStr = (string)$request->getAttribute('tenant_id', 'default');
        $category = $this->categories?->find((int)$thread->category_id);

        $lastReadPostId = $this->trackReadPosition($userId, $id, $tenantIdStr, $posts);
        $postIds = array_map(static fn (object $p): int => (int)($p->id ?? 0), $posts);
        $reactionsMap = $this->reactions?->summariesForPosts($tenantId, $postIds, $userId > 0 ? $userId : null) ?? [];

        $authorsMap = $this->postAssembler->buildAuthorsMap($this->users, $posts, (int)$thread->user_id);
        $this->enrichThreadAuthor($thread, $authorsMap);

        $anonFallback = $this->translator->trans('threads.anonymous_author');
        $postViews = $this->postAssembler->buildPostViews($posts, $authorsMap, $id, $anonFallback);
        [$solutionPost, $solutionJumpUrl] = $this->postAssembler->buildSolutionPost(
            $this->posts,
            $this->settings,
            $this->users,
            $authorsMap,
            $thread,
            $perPage,
            $anonFallback
        );

        [$postbitOrientation, $postbitConfig, $themeName] = $this->accessHelper->resolvePostbitCustomization(
            $this->view,
            $this->userPreferences,
            $userId,
            $tenantIdStr
        );

        $aiDefault = $this->aiDefaultEnabled ?? (bool)config('ai.enabled', false);
        $aiEnabled = $this->settings !== null ? (bool)$this->settings->getSetting('ai_enabled', $aiDefault) : $aiDefault;
        $threadUrl = function_exists('thread_url') ? thread_url($thread) : route('threads.show', ['id' => $id]);
        $jumpToUnreadUrl = $this->resolveJumpToUnreadUrl($userId, $id, $lastReadPostId, $totalPosts, $perPage, $threadUrl);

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
            'aiSummary' => $this->aiSummaries?->findByThreadId($id),
            'aiEnabled' => $aiEnabled,
            'title' => $thread->title,
            'threadUrl' => $threadUrl,
            'lastReadPostId' => $lastReadPostId,
            'jumpToUnreadUrl' => $jumpToUnreadUrl,
            'replyAvailability' => $this->accessHelper->resolveReplyAvailability($thread, $userId, $this->authorization, $this->translator, $solutionPost, $threadUrl),
            'postsPermissions' => $this->accessHelper->resolvePostsPermissions($userId, $this->authorization),
            'pagination' => [
                'page' => $page,
                'perPage' => $perPage,
                'total' => $totalPosts,
                'totalPages' => $totalPages,
                'offset' => $offset,
            ],
        ];
    }

    private function resolvePerPage(): int
    {
        if ($this->settings !== null) {
            $configured = $this->settings->get('threads_per_page');
            if (is_numeric($configured) && (int)$configured > 0) {
                return (int)$configured;
            }
        }
        return 20;
    }

    private function trackReadPosition(?int $userId, int $threadId, string $tenantIdStr, array $posts): ?int
    {
        if ($userId === null || $userId <= 0 || $this->readPositions === null) {
            return null;
        }

        $lastReadPostId = $this->readPositions->getReadPosition($userId, $threadId, $tenantIdStr);
        $maxPostIdOnPage = 0;
        foreach ($posts as $p) {
            $pId = (int)($p->id ?? 0);
            if ($pId > $maxPostIdOnPage) {
                $maxPostIdOnPage = $pId;
            }
        }

        if ($maxPostIdOnPage > 0) {
            $this->readPositions->setReadPosition($userId, $threadId, $maxPostIdOnPage, $tenantIdStr);
        }

        return $lastReadPostId;
    }

    private function enrichThreadAuthor(Thread $thread, array $authorsMap): void
    {
        $threadAuthorObj = $authorsMap[(int)$thread->user_id] ?? null;
        if ($threadAuthorObj !== null) {
            $thread->author_name = (string)$threadAuthorObj->username;
            $thread->author_avatar = (string)($threadAuthorObj->avatar ?? '');
            $thread->role_name = (string)($threadAuthorObj->role ?? '');
        }
    }

    private function resolveJumpToUnreadUrl(?int $userId, int $threadId, ?int $lastReadPostId, int $totalPosts, int $perPage, string $threadUrl): ?string
    {
        if ($userId === null || $userId <= 0 || $this->readPositions === null || $lastReadPostId === null || $lastReadPostId <= 0 || $totalPosts <= 0) {
            return null;
        }

        $firstUnreadPosts = $this->posts?->findBy(
            ['thread_id' => $threadId, 'id' => ['>' => $lastReadPostId]],
            ['id' => 'ASC'],
            1
        ) ?? [];

        if (!empty($firstUnreadPosts)) {
            $firstUnreadPostId = (int)($firstUnreadPosts[0]->id ?? 0);
            if ($firstUnreadPostId > 0) {
                $unreadPage = PostPageResolver::resolvePageForPost($threadId, $firstUnreadPostId, $this->posts, $this->settings, $perPage);
                return $threadUrl . '?page=' . $unreadPage . '#post-' . $firstUnreadPostId;
            }
        }

        return null;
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
