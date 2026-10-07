<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Core\Container;
use App\Cqrs\CommandBus;
use App\Cqrs\Commands\Forum\CreatePostCommand;
use App\Cqrs\Commands\Forum\CreateThreadCommand;
use App\Cqrs\Commands\Forum\RecordThreadViewCommand;
use App\Cqrs\Commands\Forum\UpdateThreadCommand;
use App\Domain\Repositories\ReadPositionRepositoryInterface;
use App\Domain\Repositories\UserRepositoryInterface;
use App\Http\Controllers\Web\Forum\ThreadDetailPresenter;
use App\Http\Controllers\Web\Forum\ThreadMutationController;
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
use App\Settings\SettingsSchemaManager;
use App\View\PageBuilder\PageBuilderRenderer;
use App\View\PageBuilder\PageType;
use App\View\TemplateEngine;

class ThreadWebController
{
    private readonly ?PrincipalAuthorizationInterface $authorization;
    private readonly PageBuilderRenderer $renderer;
    private readonly ?ReadPositionRepositoryInterface $readPositions;
    private readonly ThreadDetailPresenter $detailPresenter;
    private readonly ThreadMutationController $mutationController;

    public function __construct(
        private readonly ThreadRepositoryInterface $threads,
        private readonly Translator $translator,
        private readonly TemplateEngine $view,
        private readonly CommandBus $commandBus,
        private readonly ?PostRepositoryInterface $posts = null,
        private readonly ?CategoryRepositoryInterface $categories = null,
        private readonly ?ThreadPrefixRepositoryInterface $prefixes = null,
        private readonly ?AiSummaryPortInterface $aiSummaries = null,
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

        $this->detailPresenter = new ThreadDetailPresenter(
            $threads,
            $translator,
            $view,
            $commandBus,
            $posts,
            $categories,
            $prefixes,
            $aiSummaries,
            $reactions,
            $users,
            $settings,
            $aiDefaultEnabled,
            $userPreferences,
            $this->readPositions,
            $this->authorization,
            $this->renderer
        );

        $this->mutationController = new ThreadMutationController(
            $threads,
            $translator,
            $view,
            $commandBus,
            $posts,
            $categories,
            $prefixes,
            $this->authorization,
            $settings
        );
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
        $canManage = $this->authorization !== null && $currentUserId > 0 && $this->authorization->allows($currentUserId, \App\Domain\Enums\SystemCapability::THREAD_MANAGE);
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
            $solvedIds = ($this->posts !== null && method_exists($this->posts, 'getSolvedThreadIds'))
                ? $this->posts->getSolvedThreadIds()
                : [];
            $criteria['id'] = $solvedIds;
        }

        $orderBy = match ($sort) {
            'oldest' => ['id' => 'ASC'],
            'views' => ['views' => 'DESC'],
            default => ['id' => 'DESC'],
        };

        $totalThreads = $this->threads->count($criteria);
        $threads = $this->threads->findBy($criteria, $orderBy, $perPage, $offset);
        if (!$canManage) {
            $threads = array_values(array_filter($threads, static fn ($t): bool => !(bool)($t->is_private ?? false)));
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

    public function show(Psr7Request $request, string|int|null $slug = null, ?int $id = null): Psr7Response
    {
        return $this->detailPresenter->show($request, $slug, $id);
    }

    public function create(Psr7Request $request): Psr7Response
    {
        return $this->mutationController->create($request);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        return $this->mutationController->store($request);
    }

    public function edit(Psr7Request $request, int $id): Psr7Response
    {
        return $this->mutationController->edit($request, $id);
    }

    public function update(Psr7Request $request, int $id): Psr7Response
    {
        return $this->mutationController->update($request, $id);
    }

    public function storeReply(Psr7Request $request, int $threadId): Psr7Response
    {
        return $this->mutationController->storeReply($request, $threadId);
    }

    public function acceptSolution(Psr7Request $request, int $threadId, int $postId): Psr7Response
    {
        return $this->mutationController->acceptSolution($request, $threadId, $postId);
    }
}
