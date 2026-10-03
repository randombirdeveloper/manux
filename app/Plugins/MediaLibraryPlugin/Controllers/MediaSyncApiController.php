<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Controllers;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Response;
use App\Plugins\MediaLibraryPlugin\Services\MediaSyncHubService;
use Psr\Http\Message\ServerRequestInterface;

final class MediaSyncApiController extends ApiController
{
    private MediaSyncHubService $syncHub;

    public function __construct(?MediaSyncHubService $syncHub = null)
    {
        parent::__construct();
        $this->syncHub = $syncHub ?? new MediaSyncHubService();
    }

    public function sync(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $body = (array)$request->getParsedBody();

        $provider = trim((string)($body['provider'] ?? ''));
        $token = trim((string)($body['token'] ?? ($body['username'] ?? '')));
        $strategy = trim((string)($body['strategy'] ?? 'latest_timestamp'));

        if ($provider === '' || $token === '') {
            return $this->jsonError('validation.required', 422);
        }

        try {
            $result = $this->syncHub->syncUserMedia($userId, $provider, $token, $strategy, $tenantId);
            return $this->jsonResponse($result);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError('errors.not_found', 404);
        }
    }

    public function status(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');

        $logs = $this->syncHub->getSyncLogs($userId, $tenantId);
        $providers = $this->syncHub->getRegisteredProviders();

        return $this->jsonResponse([
            'providers' => $providers,
            'recent_sync_logs' => $logs,
        ]);
    }
}
