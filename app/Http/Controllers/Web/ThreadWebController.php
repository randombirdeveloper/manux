<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Core\Container;
use App\Cqrs\CommandBus;
use App\Cqrs\Commands\AcceptSolutionCommand;
use App\Cqrs\Commands\CreatePostCommand;
use App\Cqrs\Commands\CreateThreadCommand;
use App\Cqrs\Commands\RecordThreadViewCommand;
use App\Cqrs\Commands\UpdateThreadCommand;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Repositories\ReadPositionRepositoryInterface;
use App\Domain\Repositories\UserRepositoryInterface;
use App\Http\Helpers\WebAuthHelper;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\Engagement\Domain\Repository\PostReactionRepositoryInterface;
use App\Modules\Experience\Domain\Repository\UserThemePreferenceRepositoryInterface;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Plugins\AiAssistantPlugin\Repositories\AiSummaryRepositoryInterface;
use App\Services\PostPageResolver;
use App\Settings\SettingsSchemaManager;
use App\View\PageBuilder\PageBuilderRenderer;
use App\View\PageBuilder\PageType;
use App\View\TemplateEngine;
use App\View\ThemeCustomizer;
use App\View\ViewModels\PostViewItem;
use App\View\ViewModels\ThreadListItemView;

class ThreadWebController
{
    private readonly ?PrincipalAuthorizationInterface $authorization;
    private readonly PageBuilderRenderer $renderer;
    private readonly ?ReadPositionRepositoryInterface $readPositions;

    public function __construct(
        private readonly ThreadRepositoryInterface $threads,
        private readonly Translator $translator,
        private readonly TemplateEngine $view,
        private readonly CommandBus $commandBus,
        private readonly ?PostRepositoryInterface $posts = null,
        private readonly ?CategoryRepositoryInterface $categories = null,
        private readonly ?ThreadPrefixRepositoryInterface $prefixes = null,
        private readonly ?AiSummaryRepositoryInterface $aiSummaries = null,
        private readonly ?PostReactionRepositoryInterface $reactions = null,
        private readonly ?UserRepositoryInterface $users = null,
        private readonly ?SettingsSchemaManager $settings = null,
        private readonly ?bool $aiDefaultEnabled = null,
        private readonly ?UserThemePreferenceRepositoryInterface $userPreferences = null,
        ?ReadPositionRepositoryInterface $readPositions = null,
        ?PrincipalAuthorizationInterface $authorization = null,
        ?PageBuilderRenderer $renderer = null
    ) {
        $this->authorization = $authorization ?? (Container::getInstance()->has(PrincipalAuthorizationInterface::class) ? Container::getInstance()->get(PrincipalAuthorizationInterface::class) : null);
        $this->renderer = $renderer ?? (Container::getInstance()->has(PageBuilderRenderer::class) ? Container::getInstance()->get(PageBuilderRenderer::class) : new PageBuilderRenderer());
        $this->readPositions = $readPositions ?? (Container::getInstance()->has(ReadPositionRepositoryInterface::class) ? Container::getInstance()->get(ReadPositionRepositoryInterface::class) : null);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $params = $request->getQueryParams();
        $page = max(1, (int)($params['page'] ?? 1));
        $prefixId = isset($params['prefix']) && (int)$params['prefix'] > 0 ? (int)$params['prefix'] : null;
        $categoryId = isset($params['category_id']) && (int)$params['category_id'] > 0 ? (int)$params['category_id'] : null;
        $sort = isset($params['sort']) ? (string)$params['sort'] : 'recent';
        $status = isset($params['status']) ? (string)$params['status'] : null;

        $perPage = \App\Services\ThreadListEnricher::resolvePerPage($this->settings);
        $offset = ($page - 1) * $perPage;

        $criteria = [];
        $currentUserId = current_user_id() ?? 0;
        $canManage = $this->authorization !== null && $currentUserId > 0 && $this->authorization->allows($currentUserId, 'thread.manage');
        if (!$canManage) {
            $criteria['is_private'] = 0;
        }
        if ($categoryId !== null) {
            $criteria['category_id'] = $categoryId;
        }
        if ($prefixId !== null) {
            $criteria['prefix_id'] = $prefixId;
        }
        if ($status === 'locked') {
            $criteria['is_locked'] = 1;
        } elseif ($status === 'pinned') {
            $criteria['is_pinned'] = 1;
        } elseif ($status === 'solved') {
            $criteria['is_solved'] = 1;
        }

        $orderBy = match ($sort) {
            'oldest' => ['id' => 'ASC'],
            'views' => ['views' => 'DESC'],
            default => ['id' => 'DESC'],
        };

        $totalThreads = $this->threads->count($criteria);
        $threads = $this->threads->findBy($criteria, $orderBy, $perPage, $offset);
        if (!$canManage) {
            $threads = array_values(array_filter($threads, static fn($t): bool => !(bool)($t->is_private ?? false)));
        }
        $totalPages = max(1, (int)ceil($totalThreads / $perPage));

        $prefixes = $this->prefixes?->findAll() ?? [];
        $threadViews = \App\Services\ThreadListEnricher::enrich(
            $threads,
            $this->translator,
            $this->users,
            $this->prefixes,
            $this->posts
        );

        $category = $categoryId !== null ? $this->categories?->find($categoryId) : null;

        $contextData = [
            'threads' => $threadViews,
            'prefixes' => $prefixes,
            'category' => $category,
            'selectedPrefixId' => $prefixId ?? 0,
            'selectedStatus' => $status,
            'selectedSort' => $sort,
            'title' => $this->translator->trans('messages.forum_discussions'),
            'pagination' => [
                'page' => $page,
                'perPage' => $perPage,
                'total' => $totalThreads,
                'totalPages' => $totalPages,
                'offset' => $offset,
            ],
        ];

        $isBoosted = (bool)$request->getAttribute('is_boosted', false)
            || strtolower($request->getHeaderLine('HX-Boosted')) === 'true';
        $isHtmxPartial = ((bool)$request->getAttribute('is_htmx', false) || strtolower($request->getHeaderLine('HX-Request')) === 'true') && !$isBoosted;

        $html = $isHtmxPartial
            ? $this->view->render('threads/index', $contextData, null)
            : $this->renderer->renderPageType(PageType::THREADS_INDEX, $contextData);

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function show(Psr7Request $request, int $id): Psr7Response
    {
        $thread = $this->threads->find($id);
        if (!$thread instanceof Thread) {
            $notFoundMsg = $this->translator->trans('messages.not_found_404');
            $html = $this->view->render('errors/404', ['message' => $notFoundMsg], 'layouts/main');
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        if (!empty($thread->is_private)) {
            $currentUserId = current_user_id() ?? 0;
            $participantIds = [];
            if (!empty($thread->participants)) {
                $decoded = json_decode((string)$thread->participants, true);
                if (is_array($decoded)) {
                    $participantIds = array_map('intval', $decoded);
                }
            }
            $canManage = $this->authorization !== null && $this->authorization->allows($currentUserId, 'thread.manage');
            if ($currentUserId === 0 || ((int)$thread->user_id !== $currentUserId && !in_array($currentUserId, $participantIds, true) && !$canManage)) {
                $html = $this->view->render('errors/403', [
                    'pageTitle' => $this->translator->trans('errors.forbidden'),
                    'pageContent' => $this->translator->trans('auth.forbidden'),
                ]);
                return new Psr7Response(403, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
            }
        }

        $thread = $this->commandBus->dispatch(new RecordThreadViewCommand($id));
        if (!$thread instanceof Thread) {
            $notFoundMsg = $this->translator->trans('messages.not_found_404');
            $html = $this->view->render('errors/404', ['message' => $notFoundMsg], 'layouts/main');
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $params = $request->getQueryParams();
        $page = max(1, (int)($params['page'] ?? 1));
        $perPage = 20;
        if ($this->settings !== null) {
            $configured = $this->settings->get('threads_per_page');
            if (is_numeric($configured) && (int)$configured > 0) {
                $perPage = (int)$configured;
            }
        }

        $offset = ($page - 1) * $perPage;

        $totalPosts = $this->posts?->count(['thread_id' => $id]) ?? 0;
        $totalPages = max(1, (int)ceil($totalPosts / $perPage));
        if ($page > $totalPages && $totalPosts > 0) {
            $baseUrl = function_exists('route') ? route('threads.show', ['id' => $id]) : "/threads/{$id}";
            return new Psr7Response(302, ['Location' => $baseUrl . '?page=' . $totalPages], '');
        }

        $posts = $this->posts?->findBy(['thread_id' => $id], ['id' => 'ASC'], $perPage, $offset) ?? [];

        $userId = current_user_id();
        $tenantId = (int)$request->getAttribute('tenant_id', 1);
        $tenantIdStr = (string)$request->getAttribute('tenant_id', 'default');
        $category = $this->categories?->find((int)$thread->category_id);

        $lastReadPostId = null;
        if ($userId !== null && $userId > 0 && $this->readPositions !== null) {
            $lastReadPostId = $this->readPositions->getReadPosition($userId, $id, $tenantIdStr);

            $maxPostIdOnPage = 0;
            foreach ($posts as $p) {
                $pId = (int)($p->id ?? 0);
                if ($pId > $maxPostIdOnPage) {
                    $maxPostIdOnPage = $pId;
                }
            }

            if ($maxPostIdOnPage > 0) {
                $this->readPositions->setReadPosition($userId, $id, $maxPostIdOnPage, $tenantIdStr);
            }
        }

        $postIds = array_map(static fn(object $p): int => (int)($p->id ?? 0), $posts);
        $reactionsMap = $this->reactions?->summariesForPosts($tenantId, $postIds, $userId > 0 ? $userId : null) ?? [];

        $authorsMap = [];
        if ($this->users !== null) {
            $authorIds = array_values(array_unique(array_filter(array_map(static fn(object $p): int => (int)($p->user_id ?? 0), $posts))));
            if (!in_array((int)$thread->user_id, $authorIds, true)) {
                $authorIds[] = (int)$thread->user_id;
            }
            $usersList = $this->users->findBy(['id' => $authorIds]);
            foreach ($usersList as $u) {
                $authorsMap[(int)$u->id] = $u;
            }
        }

        $threadAuthorObj = $authorsMap[(int)$thread->user_id] ?? null;
        if ($threadAuthorObj !== null) {
            $thread->author_name = (string)$threadAuthorObj->username;
            $thread->author_avatar = (string)($threadAuthorObj->avatar ?? '');
            $thread->role_name = (string)($threadAuthorObj->role ?? '');
        }

        $anonFallback = $this->translator->trans('threads.anonymous_author');
        $postViews = [];
        foreach ($posts as $post) {
            $uid = (int)($post->user_id ?? 0);
            $u = $authorsMap[$uid] ?? null;
            $authorName = $u !== null ? (string)$u->username : (string)($post->author_name ?? $post->username ?? $anonFallback);
            $authorAvatar = $u !== null ? (string)($u->avatar ?? '') : (string)($post->author_avatar ?? $post->avatar ?? '');
            $roleName = $u !== null ? (string)($u->role ?? '') : (string)($post->role_name ?? '');
            $customTitle = $u !== null ? (string)($u->custom_title ?? '') : (string)($post->custom_title ?? '');
            $authorPostsCount = $u !== null ? (int)($u->post_count ?? 1) : (int)($post->author_posts_count ?? 1);
            $authorJoined = $u !== null ? (string)($u->created_at ?? '') : (string)($post->author_joined ?? '');
            $authorReputation = $u !== null ? (int)($u->reputation ?? 0) : (int)($post->author_reputation ?? 0);
            $isOnline = $u !== null ? !empty($u->is_online) : false;

            $postViews[] = new PostViewItem(
                id: (int)$post->id,
                threadId: (int)($post->thread_id ?? $id),
                userId: $uid,
                authorName: $authorName,
                authorAvatar: $authorAvatar,
                roleName: $roleName,
                customTitle: $customTitle,
                authorPostsCount: $authorPostsCount,
                authorJoined: $authorJoined,
                authorReputation: $authorReputation,
                isOnline: $isOnline,
                createdAt: (string)($post->created_at ?? ''),
                isSolution: !empty($post->is_solution),
                content: (string)($post->content ?? ''),
                signature: (string)($post->signature ?? ($u->signature ?? ''))
            );
        }

        $solutionPost = null;
        $solutionJumpUrl = null;
        $solutionPosts = $this->posts?->findBy(['thread_id' => $id, 'is_solution' => 1], [], 1) ?? [];
        if (!empty($solutionPosts)) {
            $solutionPostRaw = $solutionPosts[0];
            $solId = is_object($solutionPostRaw) && isset($solutionPostRaw->id) ? (int)$solutionPostRaw->id : 0;
            if ($solId > 0) {
                $solPage = PostPageResolver::resolvePageForPost($id, $solId, $this->posts, $this->settings, $perPage);
                $baseUrl = function_exists('route') ? route('threads.show', ['id' => $id]) : "/threads/{$id}";
                $solutionJumpUrl = $baseUrl . '?page=' . $solPage . '#post-' . $solId;

                $solUserId = (int)($solutionPostRaw->user_id ?? 0);
                $solAuthor = $authorsMap[$solUserId] ?? ($this->users?->find($solUserId));
                $solAuthorName = $solAuthor !== null ? (string)$solAuthor->username : $anonFallback;
                $solAuthorAvatar = $solAuthor !== null ? (string)($solAuthor->avatar ?? '') : '';

                $solutionPost = (object)[
                    'id' => $solId,
                    'thread_id' => $id,
                    'user_id' => $solUserId,
                    'author_name' => $solAuthorName,
                    'author_avatar' => $solAuthorAvatar,
                    'content' => (string)($solutionPostRaw->content ?? ''),
                    'created_at' => (string)($solutionPostRaw->created_at ?? ''),
                    'is_solution' => true,
                ];
            }
        }

        $tenantId = (string)$request->getAttribute('tenant_id', 'default');
        $themeName = $this->view->getThemeManager()->getActiveTheme();

        $customizer = Container::getInstance()->has(ThemeCustomizer::class) ? Container::getInstance()->get(ThemeCustomizer::class) : null;
        $customs = $customizer !== null ? $customizer->getCustomizations($themeName, $tenantId, 'postbit') : [];
        $defaultOrientation = (string)($customs['postbit']['orientation'] ?? 'horizontal');
        $allowOverride = !isset($customs['postbit']['user_override_allowed']) || $customs['postbit']['user_override_allowed'] === '1' || $customs['postbit']['user_override_allowed'] === true;

        $postbitOrientation = $defaultOrientation;
        if ($allowOverride && $this->userPreferences !== null && $userId !== null && $userId > 0) {
            $userPrefs = $this->userPreferences->getPreferences($userId, $tenantId, $themeName);
            $rawOrientation = $userPrefs['postbit_orientation'] ?? $userPrefs['postbit_layout'] ?? null;
            if ($rawOrientation !== null && in_array($rawOrientation, ['horizontal', 'vertical'], true)) {
                $postbitOrientation = (string)$rawOrientation;
            }
        }

        $totalPages = max(1, (int)ceil($totalPosts / $perPage));
        $totalReplies = max(0, $totalPosts - 1);

        $aiDefault = $this->aiDefaultEnabled ?? (bool)config('ai.enabled', false);
        $aiEnabled = $this->settings !== null
            ? (bool)$this->settings->getSetting('ai_enabled', $aiDefault)
            : $aiDefault;

        $threadUrl = function_exists('route') ? route('threads.show', ['id' => $id]) : "/threads/{$id}";

        $jumpToUnreadUrl = null;
        if ($userId !== null && $userId > 0 && $this->readPositions !== null && $lastReadPostId !== null && $lastReadPostId > 0 && $totalPosts > 0) {
            $firstUnreadPosts = $this->posts?->findBy(
                ['thread_id' => $id],
                ['id' => 'ASC']
            ) ?? [];
            $firstUnreadPostId = null;
            foreach ($firstUnreadPosts as $p) {
                $pId = (int)($p->id ?? 0);
                if ($pId > $lastReadPostId) {
                    $firstUnreadPostId = $pId;
                    break;
                }
            }
            if ($firstUnreadPostId !== null) {
                $unreadPage = PostPageResolver::resolvePageForPost($id, $firstUnreadPostId, $this->posts, $this->settings, $perPage);
                $jumpToUnreadUrl = $threadUrl . '?page=' . $unreadPage . '#post-' . $firstUnreadPostId;
            }
        }
        $isLocked = !empty($thread->is_locked);
        $isSolved = !empty($thread->is_solved) || $solutionPost !== null;
        $isGuest = ($userId === null || $userId <= 0);

        $canReply = false;
        $replyStatus = 'unauthorized';
        $unauthorizedReason = '';

        if ($isLocked) {
            $replyStatus = 'locked';
            $unauthorizedReason = $this->translator->trans('threads.locked_message');
        } elseif ($isGuest) {
            $replyStatus = 'guest';
        } else {
            $allowsReply = $this->authorization === null || $this->authorization->allows($userId, 'post.create');
            if ($allowsReply) {
                $canReply = true;
                $replyStatus = 'authorized';
            } else {
                $replyStatus = 'unauthorized';
                $unauthorizedReason = $this->translator->trans('threads.reply_not_authorized');
            }
        }

        $loginUrl = (function_exists('route') ? route('login') : '/login') . '?return_to=' . urlencode($threadUrl . '#reply-editor');
        $replyAvailability = [
            'status' => $replyStatus,
            'can_reply' => $canReply,
            'is_locked' => $isLocked,
            'is_solved' => $isSolved,
            'is_guest' => $isGuest,
            'login_url' => $loginUrl,
            'reason' => $unauthorizedReason,
        ];

        $canManageThreads = $this->authorization !== null && $userId !== null && $userId > 0 && ($this->authorization->allows($userId, 'thread.manage') || $this->authorization->allows($userId, 'post.edit_any'));
        $canDeleteAnyPost = $this->authorization !== null && $userId !== null && $userId > 0 && ($this->authorization->allows($userId, 'post.delete_any') || $this->authorization->allows($userId, 'thread.manage'));
        $canEditOwnPost = $this->authorization !== null && $userId !== null && $userId > 0 ? $this->authorization->allows($userId, 'post.edit') : ($userId !== null && $userId > 0);
        $canDeleteOwnPost = $this->authorization !== null && $userId !== null && $userId > 0 ? $this->authorization->allows($userId, 'post.delete') : ($userId !== null && $userId > 0);

        $postsPermissions = [
            'can_manage_threads' => $canManageThreads,
            'can_delete_any_post' => $canDeleteAnyPost,
            'can_edit_own_post' => $canEditOwnPost,
            'can_delete_own_post' => $canDeleteOwnPost,
        ];

        $postbitConfig = (array)($customs['postbit'] ?? []);

        $contextData = [
            'thread' => $thread,
            'category' => $category,
            'posts' => $postViews,
            'solutionPost' => $solutionPost,
            'solutionJumpUrl' => $solutionJumpUrl,
            'postbitOrientation' => $postbitOrientation,
            'postbitConfig' => $postbitConfig,
            'postbitPreferenceKey' => 'postbit:' . $tenantId . ':' . $themeName . ':' . ($userId ?? 0),
            'isThreadDetail' => true,
            'totalReplies' => $totalReplies,
            'reactions' => $reactionsMap,
            'aiSummary' => $this->aiSummaries?->findByThreadId($id),
            'aiEnabled' => $aiEnabled,
            'title' => $thread->title,
            'threadUrl' => $threadUrl,
            'lastReadPostId' => $lastReadPostId,
            'jumpToUnreadUrl' => $jumpToUnreadUrl,
            'replyAvailability' => $replyAvailability,
            'postsPermissions' => $postsPermissions,
            'pagination' => [
                'page' => $page,
                'perPage' => $perPage,
                'total' => $totalPosts,
                'totalPages' => $totalPages,
                'offset' => $offset,
            ],
        ];

        $isBoosted = (bool)$request->getAttribute('is_boosted', false)
            || strtolower($request->getHeaderLine('HX-Boosted')) === 'true';
        $isHtmxPartial = ((bool)$request->getAttribute('is_htmx', false) || strtolower($request->getHeaderLine('HX-Request')) === 'true') && !$isBoosted;

        $html = $isHtmxPartial
            ? $this->view->render('threads/show', $contextData, null)
            : $this->renderer->renderPageType(PageType::THREAD_DETAIL, $contextData);

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function create(Psr7Request $request): Psr7Response
    {
        $categories = $this->categories?->findAll() ?? [];
        $categoryId = (int)($request->getQueryParams()['category_id'] ?? 0);
        $roleId = (int)$request->getAttribute('auth_role_id', 0);
        if ($categoryId > 0 && $this->prefixes !== null) {
            $prefixes = $this->prefixes->findForCategory($categoryId, $roleId > 0 ? $roleId : null);
        } else {
            $prefixes = $this->prefixes?->findAll() ?? [];
        }

        $html = $this->view->render('threads/create', [
            'categories' => $categories,
            'prefixes' => $prefixes,
            'title' => $this->translator->trans('messages.create_thread'),
            'oldCategoryId' => $categoryId > 0 ? $categoryId : null,
        ], 'layouts/main');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $title = trim((string)($body['title'] ?? ''));
        $content = trim((string)($body['content'] ?? ''));
        $categoryId = (int)($body['category_id'] ?? 1);
        $prefixId = isset($body['prefix_id']) && $body['prefix_id'] !== '' ? (int)$body['prefix_id'] : null;

        if ($title === '' || $content === '') {
            $categories = $this->categories?->findAll() ?? [];
            $roleId = (int)$request->getAttribute('auth_role_id', 0);
            if ($categoryId > 0 && $this->prefixes !== null) {
                $prefixes = $this->prefixes->findForCategory($categoryId, $roleId > 0 ? $roleId : null);
            } else {
                $prefixes = $this->prefixes?->findAll() ?? [];
            }
            $html = $this->view->render('threads/create', [
                'categories' => $categories,
                'prefixes' => $prefixes,
                'error' => $this->translator->trans('errors.validation_failed'),
                'title' => $this->translator->trans('messages.create_thread'),
                'oldTitle' => $title,
                'oldContent' => $content,
                'oldCategoryId' => $categoryId,
                'oldPrefixId' => $prefixId,
            ], 'layouts/main');
            return new Psr7Response(400, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $thread = $this->commandBus->dispatch(new CreateThreadCommand(
            $categoryId,
            WebAuthHelper::resolveUserId(),
            $title,
            $content,
            $prefixId
        ));
        if (!$thread instanceof Thread) {
            throw new \RuntimeException('Failed to create thread.');
        }
        $threadId = (int)($thread->id ?? 0);

        $redirectUrl = function_exists('route') ? route('threads.show', ['id' => $threadId]) : "/threads/{$threadId}";
        return new Psr7Response(302, ['Location' => $redirectUrl], '');
    }

    public function edit(Psr7Request $request, int $id): Psr7Response
    {
        $thread = $this->threads->find($id);
        if (!$thread instanceof Thread) {
            $notFoundMsg = $this->translator->trans('messages.not_found_404');
            $html = $this->view->render('errors/404', ['message' => $notFoundMsg], 'layouts/main');
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $categories = $this->categories?->findAll() ?? [];
        $catId = (int)$thread->category_id;
        $roleId = (int)$request->getAttribute('auth_role_id', 0);
        if ($catId > 0 && $this->prefixes !== null) {
            $prefixes = $this->prefixes->findForCategory($catId, $roleId > 0 ? $roleId : null);
        } else {
            $prefixes = $this->prefixes?->findAll() ?? [];
        }

        $html = $this->view->render('threads/edit', [
            'thread' => $thread,
            'categories' => $categories,
            'prefixes' => $prefixes,
            'title' => $this->translator->trans('admin.modules.topics.edit_topic'),
        ], 'layouts/main');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function update(Psr7Request $request, int $id): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $title = trim((string)($body['title'] ?? ''));
        $content = trim((string)($body['content'] ?? ''));
        $categoryId = (int)($body['category_id'] ?? 1);
        $prefixId = isset($body['prefix_id']) && $body['prefix_id'] !== '' ? (int)$body['prefix_id'] : null;

        if ($title === '' || $content === '') {
            $categories = $this->categories?->findAll() ?? [];
            $roleId = (int)$request->getAttribute('auth_role_id', 0);
            if ($categoryId > 0 && $this->prefixes !== null) {
                $prefixes = $this->prefixes->findForCategory($categoryId, $roleId > 0 ? $roleId : null);
            } else {
                $prefixes = $this->prefixes?->findAll() ?? [];
            }
            $thread = $this->threads->find($id);
            if (!$thread instanceof Thread) {
                $notFoundMsg = $this->translator->trans('messages.not_found_404');
                $html = $this->view->render('errors/404', ['message' => $notFoundMsg], 'layouts/main');
                return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
            }
            $thread->title = $title;
            $thread->content = $content;
            $thread->category_id = $categoryId;
            $thread->prefix_id = $prefixId;
            $html = $this->view->render('threads/edit', [
                'thread' => $thread,
                'categories' => $categories,
                'prefixes' => $prefixes,
                'error' => $this->translator->trans('errors.validation_failed'),
                'title' => $this->translator->trans('admin.modules.topics.edit_topic'),
            ], 'layouts/main');
            return new Psr7Response(400, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $this->commandBus->dispatch(new UpdateThreadCommand(
            $id,
            WebAuthHelper::resolveUserId(),
            $categoryId,
            $title,
            $content,
            $prefixId,
            !empty($body['is_pinned']),
            !empty($body['is_locked'])
        ));

        $redirectUrl = function_exists('route') ? route('threads.show', ['id' => $id]) : "/threads/{$id}";
        return new Psr7Response(302, ['Location' => $redirectUrl], '');
    }

    public function storeReply(Psr7Request $request, int $threadId): Psr7Response
    {
        $thread = $this->threads->find($threadId);
        if (!$thread instanceof Thread) {
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], $this->translator->trans('messages.thread_not_found'));
        }

        if (!empty($thread->is_locked)) {
            $isJson = $request->getHeaderLine('Accept') === 'application/json'
                || str_contains((string)$request->getHeaderLine('Content-Type'), 'application/json')
                || strtolower((string)$request->getHeaderLine('X-Requested-With')) === 'xmlhttprequest';
            if ($isJson) {
                return new Psr7Response(422, ['Content-Type' => 'application/json'], (string)json_encode([
                    'error' => [
                        'code' => 'thread_locked',
                        'message' => $this->translator->trans('threads.locked_message'),
                    ],
                ]));
            }
            $_SESSION['flash_error'] = $this->translator->trans('threads.locked_message');
            $redirectUrl = function_exists('route') ? route('threads.show', ['id' => $threadId]) : "/threads/{$threadId}";
            return new Psr7Response(302, ['Location' => $redirectUrl], '');
        }

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $content = trim((string)($body['content'] ?? ''));

        if ($content === '') {
            $_SESSION['flash_error'] = $this->translator->trans('errors.content_required');
            $redirectUrl = function_exists('route') ? route('threads.show', ['id' => $threadId]) : "/threads/{$threadId}";
            return new Psr7Response(302, ['Location' => $redirectUrl], '');
        }

        $command = new CreatePostCommand($threadId, WebAuthHelper::resolveUserId(), $content);
        $newPost = $this->commandBus->dispatch($command);
        $newPostId = is_object($newPost) && isset($newPost->id) ? (int)$newPost->id : 0;

        $targetPage = PostPageResolver::resolvePageForPost($threadId, $newPostId, $this->posts, $this->settings);

        $baseUrl = function_exists('route') ? route('threads.show', ['id' => $threadId]) : "/threads/{$threadId}";
        $redirectUrl = $baseUrl . '?page=' . $targetPage . ($newPostId > 0 ? '#post-' . $newPostId : '');
        return new Psr7Response(302, ['Location' => $redirectUrl], '');
    }

    public function acceptSolution(Psr7Request $request, int $threadId, int $postId): Psr7Response
    {
        $this->commandBus->dispatch(new AcceptSolutionCommand($threadId, $postId, WebAuthHelper::resolveUserId()));
        $_SESSION['flash_success'] = $this->translator->trans('threads.solution_accepted');
        return new Psr7Response(302, ['Location' => route('threads.show', ['id' => $threadId])], '');
    }
}
