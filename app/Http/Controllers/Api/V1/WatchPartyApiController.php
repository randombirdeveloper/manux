<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Services\WatchPartyService;
use App\Http\Psr7Response;
use Psr\Http\Message\ServerRequestInterface;

final class WatchPartyApiController extends ApiController
{
    private WatchPartyService $watchPartyService;

    public function __construct(?WatchPartyService $watchPartyService = null)
    {
        parent::__construct();
        $this->watchPartyService = $watchPartyService ?? app(WatchPartyService::class);
    }

    public function index(ServerRequestInterface $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $params = $request->getQueryParams();
        $limit = isset($params['limit']) ? max(1, min(100, (int)$params['limit'])) : 20;

        $parties = $this->watchPartyService->listActiveParties($tenantId, $limit);
        return $this->jsonResponse([
            'watch_parties' => $parties,
        ]);
    }

    public function show(ServerRequestInterface $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $id = (int)($request->getAttribute('id') ?? 0);

        if ($id <= 0) {
            return $this->jsonError('validation.required', 422);
        }

        $party = $this->watchPartyService->getPartyState($id, $tenantId);
        if ($party === null) {
            return $this->jsonError('errors.not_found', 404);
        }

        return $this->jsonResponse([
            'watch_party' => $party,
        ]);
    }

    public function create(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $body = (array)$request->getParsedBody();

        $title = trim((string)($body['title'] ?? ''));
        if ($title === '') {
            return $this->jsonError('validation.required', 422);
        }

        try {
            $party = $this->watchPartyService->createParty($userId, $body, $tenantId);
            return $this->jsonResponse([
                'message' => 'watch_parties.created_success',
                'watch_party' => $party,
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function join(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $id = (int)($request->getAttribute('id') ?? 0);
        $body = (array)$request->getParsedBody();

        if ($id <= 0) {
            $id = (int)($body['party_id'] ?? 0);
        }

        if ($id <= 0) {
            return $this->jsonError('validation.required', 422);
        }

        try {
            $this->watchPartyService->joinParty($id, $userId, $tenantId);
            return $this->jsonResponse([
                'message' => 'watch_parties.joined_success',
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function leave(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $id = (int)($request->getAttribute('id') ?? 0);
        $body = (array)$request->getParsedBody();

        if ($id <= 0) {
            $id = (int)($body['party_id'] ?? 0);
        }

        if ($id <= 0) {
            return $this->jsonError('validation.required', 422);
        }

        $success = $this->watchPartyService->leaveParty($id, $userId, $tenantId);
        if (!$success) {
            return $this->jsonError('errors.not_found', 404);
        }

        return $this->jsonResponse([
            'message' => 'watch_parties.left_success',
        ]);
    }

    public function syncState(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $id = (int)($request->getAttribute('id') ?? 0);
        $body = (array)$request->getParsedBody();

        if ($id <= 0) {
            $id = (int)($body['party_id'] ?? 0);
        }

        $state = trim((string)($body['state'] ?? 'paused'));
        $timestampSec = (float)($body['timestamp_sec'] ?? 0.0);

        if ($id <= 0) {
            return $this->jsonError('validation.required', 422);
        }

        try {
            $synced = $this->watchPartyService->syncPlaybackState($id, $userId, $state, $timestampSec, $tenantId);
            return $this->jsonResponse([
                'message' => 'watch_parties.state_synced',
                'sync' => $synced,
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function chat(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $id = (int)($request->getAttribute('id') ?? 0);
        $body = (array)$request->getParsedBody();

        if ($id <= 0) {
            $id = (int)($body['party_id'] ?? 0);
        }

        $message = trim((string)($body['message'] ?? ''));
        $timestampSec = isset($body['timestamp_sec']) ? (float)$body['timestamp_sec'] : null;

        if ($id <= 0 || $message === '') {
            return $this->jsonError('validation.required', 422);
        }

        try {
            $chat = $this->watchPartyService->sendChatMessage($id, $userId, $message, $timestampSec, $tenantId);
            return $this->jsonResponse([
                'message' => 'watch_parties.message_sent',
                'chat' => $chat,
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function getChat(ServerRequestInterface $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $id = (int)($request->getAttribute('id') ?? 0);
        $params = $request->getQueryParams();
        $limit = isset($params['limit']) ? max(1, min(100, (int)$params['limit'])) : 50;

        if ($id <= 0) {
            return $this->jsonError('validation.required', 422);
        }

        $messages = $this->watchPartyService->getPartyMessages($id, $tenantId, $limit);
        return $this->jsonResponse([
            'messages' => $messages,
        ]);
    }
}
