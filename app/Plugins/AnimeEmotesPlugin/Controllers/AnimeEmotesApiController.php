<?php

declare(strict_types=1);

namespace App\Plugins\AnimeEmotesPlugin\Controllers;

use App\Http\Response;
use App\Plugins\AnimeEmotesPlugin\Services\EmoteCatalogService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class AnimeEmotesApiController
{
    private EmoteCatalogService $catalogService;

    public function __construct(EmoteCatalogService $catalogService)
    {
        $this->catalogService = $catalogService;
    }

    public function catalog(ServerRequestInterface $request): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $catalog = $this->catalogService->getActiveCatalog($tenantId);

        $response = Response::json($catalog);
        return $response
            ->withHeader('Cache-Control', 'public, max-age=300')
            ->withHeader('Access-Control-Allow-Origin', '*');
    }

    public function search(ServerRequestInterface $request): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $queryParams = $request->getQueryParams();
        $query = (string)($queryParams['q'] ?? '');

        $results = $this->catalogService->search($tenantId, $query);

        return Response::json([
            'query' => $query,
            'count' => count($results),
            'results' => $results,
        ]);
    }
}
