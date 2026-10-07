<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Entities\BookmarkCollection;
use App\Domain\Entities\BookmarkNote;
use App\Domain\Repositories\BookmarkCollectionRepositoryInterface;
use App\Domain\Repositories\CommunityFeatureRepositoryInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;

final class BookmarkCollectionApiController extends ApiController
{
    private BookmarkCollectionRepositoryInterface $repo;
    private CommunityFeatureRepositoryInterface $featureRepo;

    public function __construct(
        ?BookmarkCollectionRepositoryInterface $repo = null,
        ?CommunityFeatureRepositoryInterface $featureRepo = null
    ) {
        $this->repo = $repo ?? app(BookmarkCollectionRepositoryInterface::class);
        $this->featureRepo = $featureRepo ?? app(CommunityFeatureRepositoryInterface::class);
    }

    private function checkFeatureEnabled(string $tenantId): bool
    {
        return $this->featureRepo->isEnabled('bookmark_collections', $tenantId);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantAttr = $request->getAttribute('tenant_id', 'default');
        $tenantId = is_scalar($tenantAttr) ? (string)$tenantAttr : 'default';

        if (!$this->checkFeatureEnabled($tenantId)) {
            return $this->jsonResponse([
                'error' => 'feature_disabled',
                'message' => __('messages.collections_feature_disabled'),
            ], 403);
        }

        $collections = $this->repo->listCollections($userId, $tenantId);
        $data = array_map(static fn (BookmarkCollection $c): array => [
            'id' => $c->id,
            'name' => $c->name,
            'created_at' => $c->created_at,
            'updated_at' => $c->updated_at,
        ], $collections);

        return $this->jsonResponse($data);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantAttr = $request->getAttribute('tenant_id', 'default');
        $tenantId = is_scalar($tenantAttr) ? (string)$tenantAttr : 'default';

        if (!$this->checkFeatureEnabled($tenantId)) {
            return $this->jsonResponse([
                'error' => 'feature_disabled',
                'message' => __('messages.collections_feature_disabled'),
            ], 403);
        }

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $name = isset($body['name']) ? trim((string)$body['name']) : '';

        if ($name === '') {
            return $this->jsonResponse([
                'error' => 'validation_error',
                'message' => __('validation.required', ['field' => 'name']),
            ], 422);
        }

        $col = $this->repo->createCollection($userId, $name, $tenantId);

        return $this->jsonResponse([
            'id' => $col->id,
            'name' => $col->name,
            'message' => __('messages.collection_created'),
        ], 201);
    }

    public function show(Psr7Request $request, int $id): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantAttr = $request->getAttribute('tenant_id', 'default');
        $tenantId = is_scalar($tenantAttr) ? (string)$tenantAttr : 'default';

        if (!$this->checkFeatureEnabled($tenantId)) {
            return $this->jsonResponse([
                'error' => 'feature_disabled',
                'message' => __('messages.collections_feature_disabled'),
            ], 403);
        }

        $col = $this->repo->findCollection($id, $userId, $tenantId);
        if (!$col) {
            return $this->jsonResponse([
                'error' => 'not_found',
                'message' => __('messages.collection_not_found'),
            ], 404);
        }

        $items = $this->repo->listItems($id, $userId, $tenantId);

        return $this->jsonResponse([
            'collection' => [
                'id' => $col->id,
                'name' => $col->name,
                'created_at' => $col->created_at,
                'updated_at' => $col->updated_at,
            ],
            'items' => $items,
        ]);
    }

    public function update(Psr7Request $request, int $id): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantAttr = $request->getAttribute('tenant_id', 'default');
        $tenantId = is_scalar($tenantAttr) ? (string)$tenantAttr : 'default';

        if (!$this->checkFeatureEnabled($tenantId)) {
            return $this->jsonResponse([
                'error' => 'feature_disabled',
                'message' => __('messages.collections_feature_disabled'),
            ], 403);
        }

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $name = isset($body['name']) ? trim((string)$body['name']) : '';

        if ($name === '') {
            return $this->jsonResponse([
                'error' => 'validation_error',
                'message' => __('validation.required', ['field' => 'name']),
            ], 422);
        }

        $col = $this->repo->renameCollection($id, $userId, $name, $tenantId);
        if (!$col) {
            return $this->jsonResponse([
                'error' => 'not_found',
                'message' => __('messages.collection_not_found'),
            ], 404);
        }

        return $this->jsonResponse([
            'id' => $col->id,
            'name' => $col->name,
            'message' => __('messages.collection_renamed'),
        ]);
    }

    public function destroy(Psr7Request $request, int $id): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantAttr = $request->getAttribute('tenant_id', 'default');
        $tenantId = is_scalar($tenantAttr) ? (string)$tenantAttr : 'default';

        if (!$this->checkFeatureEnabled($tenantId)) {
            return $this->jsonResponse([
                'error' => 'feature_disabled',
                'message' => __('messages.collections_feature_disabled'),
            ], 403);
        }

        $deleted = $this->repo->deleteCollection($id, $userId, $tenantId);
        if (!$deleted) {
            return $this->jsonResponse([
                'error' => 'not_found',
                'message' => __('messages.collection_not_found'),
            ], 404);
        }

        return $this->jsonResponse([
            'message' => __('messages.collection_deleted'),
        ]);
    }

    public function addItem(Psr7Request $request, int $id): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantAttr = $request->getAttribute('tenant_id', 'default');
        $tenantId = is_scalar($tenantAttr) ? (string)$tenantAttr : 'default';

        if (!$this->checkFeatureEnabled($tenantId)) {
            return $this->jsonResponse([
                'error' => 'feature_disabled',
                'message' => __('messages.collections_feature_disabled'),
            ], 403);
        }

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $threadId = isset($body['thread_id']) && is_numeric($body['thread_id']) ? (int)$body['thread_id'] : 0;

        if ($threadId <= 0) {
            return $this->jsonResponse([
                'error' => 'validation_error',
                'message' => __('validation.required', ['field' => 'thread_id']),
            ], 422);
        }

        $added = $this->repo->addItem($id, $userId, $threadId, $tenantId);
        if (!$added) {
            return $this->jsonResponse([
                'error' => 'not_found',
                'message' => __('messages.collection_not_found'),
            ], 404);
        }

        return $this->jsonResponse([
            'message' => __('messages.collection_item_added'),
            'collection_id' => $id,
            'thread_id' => $threadId,
        ]);
    }

    public function removeItem(Psr7Request $request, int $id, int $threadId): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantAttr = $request->getAttribute('tenant_id', 'default');
        $tenantId = is_scalar($tenantAttr) ? (string)$tenantAttr : 'default';

        if (!$this->checkFeatureEnabled($tenantId)) {
            return $this->jsonResponse([
                'error' => 'feature_disabled',
                'message' => __('messages.collections_feature_disabled'),
            ], 403);
        }

        $removed = $this->repo->removeItem($id, $userId, $threadId, $tenantId);

        return $this->jsonResponse([
            'message' => __('messages.collection_item_removed'),
            'removed' => $removed,
        ]);
    }

    public function getNote(Psr7Request $request, int $threadId): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantAttr = $request->getAttribute('tenant_id', 'default');
        $tenantId = is_scalar($tenantAttr) ? (string)$tenantAttr : 'default';

        if (!$this->checkFeatureEnabled($tenantId)) {
            return $this->jsonResponse([
                'error' => 'feature_disabled',
                'message' => __('messages.collections_feature_disabled'),
            ], 403);
        }

        $res = (new BookmarkNoteActionHandler($this->repo))->getNote($userId, $tenantId, $threadId);
        return $this->jsonResponse($res['data'], $res['status']);
    }

    public function saveNote(Psr7Request $request, int $threadId): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantAttr = $request->getAttribute('tenant_id', 'default');
        $tenantId = is_scalar($tenantAttr) ? (string)$tenantAttr : 'default';

        if (!$this->checkFeatureEnabled($tenantId)) {
            return $this->jsonResponse([
                'error' => 'feature_disabled',
                'message' => __('messages.collections_feature_disabled'),
            ], 403);
        }

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $res = (new BookmarkNoteActionHandler($this->repo))->saveNote($userId, $tenantId, $threadId, $body);
        return $this->jsonResponse($res['data'], $res['status']);
    }
}
