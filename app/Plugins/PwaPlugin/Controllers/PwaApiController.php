<?php

declare(strict_types=1);

namespace App\Plugins\PwaPlugin\Controllers;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Response;
use App\Plugins\PwaPlugin\Services\CacheVersionManager;
use App\Plugins\PwaPlugin\Services\OfflineSyncService;
use Psr\Http\Message\ServerRequestInterface;

final class PwaApiController extends ApiController
{
    private OfflineSyncService $syncService;
    private CacheVersionManager $cacheManager;

    public function __construct(?OfflineSyncService $syncService = null, ?CacheVersionManager $cacheManager = null)
    {
        parent::__construct();
        $this->syncService = $syncService ?? new OfflineSyncService();
        $this->cacheManager = $cacheManager ?? new CacheVersionManager();
    }

    public function cacheManifest(ServerRequestInterface $request): Psr7Response
    {
        $manifest = $this->cacheManager->getCacheManifest();
        return $this->jsonResponse($manifest);
    }

    public function sync(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $body = (array)$request->getParsedBody();
        $mutations = is_array($body['mutations'] ?? null) ? $body['mutations'] : [];

        if (empty($mutations)) {
            return $this->jsonError('validation.required', 422);
        }

        $result = $this->syncService->syncBatch($userId, $mutations, $tenantId);
        return $this->jsonResponse($result);
    }

    public function storageStats(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->currentUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $stats = $this->cacheManager->getStorageStats($userId, $tenantId);
        return $this->jsonResponse($stats);
    }
}
