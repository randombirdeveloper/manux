<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Infrastructure\Http\Controllers;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Modules\Discovery\Application\Service\SearchQueryService;
use App\Modules\Discovery\DTO\SearchRequest;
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
        $searchReq = SearchRequest::fromQueryParams($params);

        $tenantAttr = $request->getAttribute('tenant_id', 1);
        $tenantId = is_numeric($tenantAttr) ? (int)$tenantAttr : 1;
        $userId = current_user_id();

        if ($searchReq->validationError !== null) {
            $contextData = [
                'query' => $searchReq->query,
                'scope' => $searchReq->scope,
                'thread_id' => $searchReq->threadId,
                'category_id' => $searchReq->categoryId,
                'sort' => $searchReq->sort,
                'author' => $searchReq->author,
                'date_from' => $searchReq->dateFrom,
                'date_to' => $searchReq->dateTo,
                'has_solution' => $searchReq->hasSolution,
                'unanswered' => $searchReq->unanswered,
                'has_attachments' => $searchReq->hasAttachments,
                'view' => $searchReq->view,
                'view_mode' => $searchReq->view,
                'results' => [],
                'total' => 0,
                'error' => $searchReq->validationError,
                'warning' => '',
                'page' => $searchReq->page,
                'per_page' => $searchReq->perPage,
                'total_pages' => 0,
                'state' => 'invalid',
                'pageTitle' => (string)__('search_engine.title'),
                'forumStats' => \App\View\Components\Forum\ForumStatsComponent::getGlobalStats(),
            ];
            $html = $this->view->render('search/results', $contextData, 'layouts/main');
            return new Psr7Response(422, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $searchData = $this->searchService->search(
            query: $searchReq->query,
            scope: $searchReq->scope,
            threadId: $searchReq->threadId,
            tenantId: $tenantId,
            userId: $userId > 0 ? $userId : null,
            page: $searchReq->page,
            perPage: $searchReq->perPage,
            threadPostsPerPage: null,
            categoryId: $searchReq->categoryId,
            author: $searchReq->author,
            dateFrom: $searchReq->dateFrom,
            dateTo: $searchReq->dateTo,
            hasSolution: $searchReq->hasSolution,
            unanswered: $searchReq->unanswered,
            hasAttachments: $searchReq->hasAttachments,
            sort: $searchReq->sort
        );

        if (($searchData['error'] ?? '') === 'thread_not_accessible') {
            $contextData = [
                'query' => $searchReq->query,
                'scope' => 'thread',
                'thread_id' => $searchReq->threadId,
                'category_id' => $searchReq->categoryId,
                'sort' => $searchReq->sort,
                'author' => $searchReq->author,
                'date_from' => $searchReq->dateFrom,
                'date_to' => $searchReq->dateTo,
                'has_solution' => $searchReq->hasSolution,
                'unanswered' => $searchReq->unanswered,
                'has_attachments' => $searchReq->hasAttachments,
                'view' => $searchReq->view,
                'view_mode' => $searchReq->view,
                'results' => [],
                'total' => 0,
                'error' => 'thread_not_accessible',
                'warning' => '',
                'page' => $searchReq->page,
                'per_page' => $searchReq->perPage,
                'total_pages' => 0,
                'state' => 'thread_forbidden',
                'pageTitle' => (string)__('search_engine.title'),
                'forumStats' => \App\View\Components\Forum\ForumStatsComponent::getGlobalStats(),
            ];
            $html = $this->view->render('search/results', $contextData, 'layouts/main');
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $totalPages = (int)($searchData['total_pages'] ?? 0);
        if ($totalPages > 0 && $searchReq->page > $totalPages) {
            $redirectParams = $params;
            $redirectParams['page'] = $totalPages;
            $targetPath = function_exists('route_path') ? route_path('search.results') : route('search.results');
            $redirectUrl = $targetPath . '?' . http_build_query($redirectParams);
            return new Psr7Response(302, ['Location' => $redirectUrl]);
        }

        $contextData = [
            'query' => $searchReq->query,
            'scope' => (string)($searchData['scope'] ?? $searchReq->scope),
            'thread_id' => $searchData['thread_id'] ?? $searchReq->threadId,
            'category_id' => $searchReq->categoryId,
            'sort' => $searchReq->sort,
            'author' => $searchReq->author,
            'date_from' => $searchReq->dateFrom,
            'date_to' => $searchReq->dateTo,
            'has_solution' => $searchReq->hasSolution,
            'unanswered' => $searchReq->unanswered,
            'has_attachments' => $searchReq->hasAttachments,
            'view' => $searchReq->view,
            'view_mode' => $searchReq->view,
            'results' => $searchData['results'] ?? [],
            'total' => (int)($searchData['total'] ?? 0),
            'error' => (string)($searchData['error'] ?? ''),
            'warning' => (string)($searchData['warning'] ?? ''),
            'page' => $searchReq->page,
            'per_page' => $searchReq->perPage,
            'total_pages' => $totalPages,
            'pageTitle' => (string)__('search_engine.title'),
            'forumStats' => \App\View\Components\Forum\ForumStatsComponent::getGlobalStats(),
        ];

        $html = $this->view->render('search/results', $contextData, 'layouts/main');
        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
