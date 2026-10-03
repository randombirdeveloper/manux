<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Services\LoreGraphService;
use App\Http\Psr7Response;
use Psr\Http\Message\ServerRequestInterface;

final class LoreApiController extends ApiController
{
    private LoreGraphService $loreService;

    public function __construct(?LoreGraphService $loreService = null)
    {
        parent::__construct();
        $this->loreService = $loreService ?? app(LoreGraphService::class);
    }

    public function createNode(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $body = (array)$request->getParsedBody();

        $title = trim((string)($body['title'] ?? ''));
        $slug = trim((string)($body['slug'] ?? ''));

        if ($title === '' || $slug === '') {
            return $this->jsonError('validation.required', 422);
        }

        try {
            $node = $this->loreService->createNode($userId, $body, $tenantId);
            return $this->jsonResponse([
                'message' => 'lore.created_success',
                'node' => $node,
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function showNode(ServerRequestInterface $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $id = (int)($request->getAttribute('id') ?? 0);

        if ($id <= 0) {
            return $this->jsonError('validation.required', 422);
        }

        $node = $this->loreService->getNodeWithGraph($id, $tenantId);
        if ($node === null) {
            return $this->jsonError('errors.not_found', 404);
        }

        return $this->jsonResponse([
            'node' => $node,
        ]);
    }

    public function updateNode(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $id = (int)($request->getAttribute('id') ?? 0);
        $body = (array)$request->getParsedBody();

        if ($id <= 0) {
            $id = (int)($body['node_id'] ?? 0);
        }

        if ($id <= 0) {
            return $this->jsonError('validation.required', 422);
        }

        try {
            $updated = $this->loreService->updateNode($id, $userId, $body, $tenantId);
            return $this->jsonResponse([
                'message' => 'lore.updated_success',
                'node' => $updated,
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function createRelation(ServerRequestInterface $request): Psr7Response
    {
        $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $body = (array)$request->getParsedBody();

        $sourceId = (int)($body['source_node_id'] ?? 0);
        $targetId = (int)($body['target_node_id'] ?? 0);
        $relationType = trim((string)($body['relation_type'] ?? ''));
        $metadata = (array)($body['metadata'] ?? []);

        if ($sourceId <= 0 || $targetId <= 0 || $relationType === '') {
            return $this->jsonError('validation.required', 422);
        }

        try {
            $this->loreService->linkNodes($sourceId, $targetId, $relationType, $metadata, $tenantId);
            return $this->jsonResponse([
                'message' => 'lore.relation_created',
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function getRevisions(ServerRequestInterface $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $id = (int)($request->getAttribute('id') ?? 0);

        if ($id <= 0) {
            return $this->jsonError('validation.required', 422);
        }

        $revisions = $this->loreService->getNodeRevisions($id, $tenantId);
        return $this->jsonResponse([
            'node_id' => $id,
            'revisions' => $revisions,
        ]);
    }

    public function search(ServerRequestInterface $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $params = $request->getQueryParams();
        $query = trim((string)($params['q'] ?? ''));
        $nodeType = isset($params['node_type']) ? (string)$params['node_type'] : null;
        $limit = isset($params['limit']) ? max(1, min(100, (int)$params['limit'])) : 20;

        $nodes = $this->loreService->searchNodes($query, $nodeType, $tenantId, $limit);
        return $this->jsonResponse([
            'results' => $nodes,
        ]);
    }
}
