<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Search\AdminSearchService;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;

class AdminSearchController extends AbstractAdminController
{
    public function __construct(
        private readonly AdminSearchService $searchService,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $totalThreads = $this->searchService->getTotalThreads();

        return $this->render('admin/search/index', [
            'pageTitle' => $this->trans('admin.modules.search.title'),
            'activeRoute' => 'search',
            'totalThreads' => $totalThreads,
        ]);
    }

    public function reindex(Psr7Request $request): Psr7Response
    {
        $count = $this->searchService->reindexThreads();

        $accept = $request->getHeaderLine('Accept');
        if (str_contains($accept, 'text/html')) {
            $this->flashSuccess($this->trans('messages.search_reindexed_success'));
            return $this->redirect(route('admin.search'));
        }

        return $this->json([
            'success' => true,
            'data' => [
                'message' => $this->trans('messages.search_reindexed_success'),
                'reindexed_count' => $count,
            ],
            'message' => $this->trans('messages.search_reindexed_success'),
            'reindexed_count' => $count,
        ]);
    }

    public function liveSearch(Psr7Request $request): Psr7Response
    {
        $queryParams = $request->getQueryParams();
        $q = trim((string)($queryParams['q'] ?? ''));

        if ($q !== '' && mb_strlen($q) < 2) {
            return $this->json([
                'success' => true,
                'data' => [
                    'results' => [],
                    'query' => $q,
                ],
                'results' => [],
                'query' => $q,
            ]);
        }

        $results = $this->searchService->liveSearch($q);

        return $this->json([
            'success' => true,
            'data' => [
                'results' => $results,
                'query' => $q,
            ],
            'results' => $results,
            'query' => $q,
        ]);
    }
}
