<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Infrastructure\Http\Controllers;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Modules\Discovery\Application\Service\SearchQueryService;
use App\View\TemplateEngine;

final class SearchResultsController
{
    private SearchQueryService $searchService;
    private TemplateEngine $view;

    public function __construct(
        ?SearchQueryService $searchService = null,
        ?TemplateEngine $view = null
    ) {
        $this->searchService = $searchService ?? (function_exists('app') && app()->has(SearchQueryService::class) ? app(SearchQueryService::class) : new SearchQueryService());
        $this->view = $view ?? (function_exists('app') && app()->has(TemplateEngine::class) ? app(TemplateEngine::class) : new TemplateEngine());
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $params = $request->getQueryParams();
        $query = trim((string)($params['q'] ?? ''));
        $scope = strtolower(trim((string)($params['scope'] ?? 'forum')));
        if (!in_array($scope, ['forum', 'thread'], true)) {
            $scope = 'forum';
        }

        $threadId = isset($params['thread_id']) && is_numeric($params['thread_id']) ? (int)$params['thread_id'] : null;

        $page = max(1, (int)($params['page'] ?? 1));
        $perPage = 20;

        $tenantAttr = $request->getAttribute('tenant_id', 1);
        $tenantId = is_numeric($tenantAttr) ? (int)$tenantAttr : 1;
        $userId = current_user_id();

        $searchData = $this->searchService->search(
            query: $query,
            scope: $scope,
            threadId: $threadId,
            tenantId: $tenantId,
            userId: $userId > 0 ? $userId : null,
            page: $page,
            perPage: $perPage
        );

        $contextData = [
            'query' => $query,
            'scope' => (string)($searchData['scope'] ?? $scope),
            'thread_id' => $searchData['thread_id'] ?? $threadId,
            'results' => $searchData['results'] ?? [],
            'total' => (int)($searchData['total'] ?? 0),
            'error' => (string)($searchData['error'] ?? ''),
            'warning' => (string)($searchData['warning'] ?? ''),
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => (int)($searchData['total_pages'] ?? 0),
            'pageTitle' => (string)__('search_engine.title'),
            'forumStats' => \App\View\Components\Forum\ForumStatsComponent::getGlobalStats(),
        ];

        $html = $this->view->render('search/results', $contextData, 'layouts/main');
        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
