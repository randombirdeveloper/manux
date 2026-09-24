<?php

declare(strict_types=1);

namespace App\Plugins\DataSaverPlugin\Http\Controllers;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Plugins\DataSaverPlugin\Application\Service\OfflineArchiveService;

final class OfflineThreadApiController extends ApiController
{
    public function __construct(
        private readonly ?OfflineArchiveService $archiveService = null
    ) {
    }

    public function export(Psr7Request $request, string $id): Psr7Response
    {
        $threadId = (int)$id;
        $queryParams = $request->getQueryParams();
        $page = isset($queryParams['page']) && is_numeric($queryParams['page']) ? (int)$queryParams['page'] : 1;
        $tenantId = (string)$request->getAttribute('tenant_id', 'default');

        $service = $this->archiveService ?? (function_exists('app') && app()->has(OfflineArchiveService::class)
            ? app(OfflineArchiveService::class)
            : new OfflineArchiveService());

        $data = $service->exportThreadPage($threadId, $page, $tenantId);

        return $this->jsonResponse($data, 200);
    }
}
