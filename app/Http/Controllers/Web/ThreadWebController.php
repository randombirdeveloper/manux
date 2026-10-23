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
use App\Http\Controllers\Web\Forum\ThreadDetailDependencies;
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
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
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
            $this->renderer,
            new ThreadDetailDependencies(
                posts: $posts,
                categories: $categories,
                prefixes: $prefixes,
                aiSummaries: $aiSummaries,
                reactions: $reactions,
                users: $users,
                settings: $settings,
                aiDefaultEnabled: $aiDefaultEnabled,
                userPreferences: $userPreferences,
                readPositions: $this->readPositions,
                authorization: $this->authorization
            )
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
        $currentUserId = current_user_id() ?? 0;
        if (!empty($params['mine']) && (string)$params['mine'] === '1' && $currentUserId <= 0) {
            $fullUri = (string)$request->getUri();
            $targetPath = $fullUri !== '' ? $fullUri : ($request->getServerParams()['REQUEST_URI'] ?? route('threads.index'));
            $loginUrl = route('login') . '?return_to=' . urlencode($targetPath);
            return new Psr7Response(302, ['Location' => $loginUrl], '');
        }

        $canManage = $this->authorization !== null && $currentUserId > 0 && $this->authorization->allows($currentUserId, \App\Domain\Enums\SystemCapability::THREAD_MANAGE);
        $perPage = \App\Services\ThreadListEnricher::resolvePerPage($this->settings);
        $categoryId = isset($params['category_id']) && (int)$params['category_id'] > 0 ? (int)$params['category_id'] : null;

        $entityStore = method_exists($this->threads, 'getEntityStore') ? $this->threads->getEntityStore() : null;
        $queryService = new \App\Services\DiscussionQueryService(
            entityStore: $entityStore,
            threads: $this->threads,
            posts: $this->posts,
            prefixes: $this->prefixes,
            categories: $this->categories
        );

        $queryResult = $queryService->paginateDiscussions(
            queryParams: $params,
            fixedCategoryId: $categoryId,
            currentUserId: $currentUserId,
            canManage: $canManage,
            perPage: $perPage
        );

        $prefixes = $categoryId !== null && $this->prefixes !== null
            ? $this->prefixes->findForCategory($categoryId)
            : ($this->prefixes?->findAll() ?? []);

        $threadViews = \App\Services\ThreadListEnricher::enrich(
            $queryResult->threads,
            $this->translator,
            $this->users,
            $this->prefixes,
            $this->posts
        );

        $canManageCategories = $this->authorization !== null && $currentUserId > 0 && $this->authorization->allows($currentUserId, \App\Domain\Enums\SystemCapability::CATEGORY_MANAGE);
        $category = $categoryId !== null ? $this->categories?->find($categoryId) : null;
        $categoriesList = $canManageCategories
            ? ($this->categories?->findAll() ?? [])
            : ($this->categories?->findBy(['is_active' => 1]) ?? []);

        $contextData = [
            'threads' => $threadViews,
            'prefixes' => $prefixes,
            'categories' => $categoriesList,
            'category' => $category,
            'selectedPrefixId' => $queryResult->prefixId ?? 0,
            'selectedStatus' => $queryResult->statusFilter?->value ?? '',
            'selectedSort' => $queryResult->sortMode->value,
            'queryResult' => $queryResult,
            'title' => $this->translator->trans('messages.forum_discussions'),
            'pagination' => $queryResult->toPaginationArray(),
        ];

        $isHistoryRestore = (bool)$request->getAttribute('is_history_restore', false)
            || strtolower($request->getHeaderLine('HX-History-Restore-Request')) === 'true';
        $isBoosted = (bool)$request->getAttribute('is_boosted', false)
            || strtolower($request->getHeaderLine('HX-Boosted')) === 'true'
            || $isHistoryRestore;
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
