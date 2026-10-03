<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Http\Controller\Api;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Response;
use App\Modules\Discovery\Application\Service\UnifiedSearchService;
use Psr\Http\Message\ServerRequestInterface;

final class UnifiedSearchApiController extends ApiController
{
    private UnifiedSearchService $searchService;

    public function __construct(?UnifiedSearchService $searchService = null)
    {
        parent::__construct();
        $this->searchService = $searchService ?? new UnifiedSearchService();
    }

    public function search(ServerRequestInterface $request): Psr7Response
    {
        $queryParams = $request->getQueryParams();
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];

        $query = (string)($queryParams['q'] ?? ($body['q'] ?? ($queryParams['query'] ?? ($body['query'] ?? ''))));
        $limit = isset($queryParams['limit']) ? (int)$queryParams['limit'] : (isset($body['limit']) ? (int)$body['limit'] : 20);
        $limit = max(1, min(100, $limit));

        $userId = $this->currentUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');

        $result = $this->searchService->searchOmni($query, $tenantId, $userId > 0 ? $userId : null, $limit);
        return $this->jsonResponse($result);
    }
}
