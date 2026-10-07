<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Entities\SavedSearch;
use App\Domain\Repositories\CommunityFeatureRepositoryInterface;
use App\Domain\Repositories\SavedSearchRepositoryInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;

final class SavedSearchApiController extends ApiController
{
    private SavedSearchRepositoryInterface $repo;
    private CommunityFeatureRepositoryInterface $featureRepo;

    public function __construct(
        ?SavedSearchRepositoryInterface $repo = null,
        ?CommunityFeatureRepositoryInterface $featureRepo = null
    ) {
        $this->repo = $repo ?? app(SavedSearchRepositoryInterface::class);
        $this->featureRepo = $featureRepo ?? app(CommunityFeatureRepositoryInterface::class);
    }

    private function checkFeatureEnabled(string $tenantId): bool
    {
        return $this->featureRepo->isEnabled('saved_searches', $tenantId);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantAttr = $request->getAttribute('tenant_id', 'default');
        $tenantId = is_scalar($tenantAttr) ? (string)$tenantAttr : 'default';

        if (!$this->checkFeatureEnabled($tenantId)) {
            return $this->jsonResponse([
                'error' => 'feature_disabled',
                'message' => __('search_engine.saved_search_feature_disabled'),
            ], 403);
        }

        $searches = $this->repo->listUserSearches($userId, $tenantId);
        $data = array_map(fn (SavedSearch $s) => [
            'id' => $s->id,
            'name' => $s->name,
            'criteria' => $s->getCriteria(),
            'notify_in_app' => $s->notify_in_app === 1,
            'notify_email_digest' => $s->notify_email_digest === 1,
            'status' => $s->getStatus()->toLegacyString(),
            'revision' => $s->revision,
            'created_at' => $s->created_at,
            'updated_at' => $s->updated_at,
        ], $searches);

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
                'message' => __('search_engine.saved_search_feature_disabled'),
            ], 403);
        }

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $name = isset($body['name']) ? trim((string)$body['name']) : '';
        $criteria = isset($body['criteria']) && is_array($body['criteria']) ? $body['criteria'] : [];

        if ($name === '') {
            return $this->jsonResponse([
                'error' => 'validation_error',
                'message' => __('validation.required', ['field' => 'name']),
            ], 422);
        }

        $search = new SavedSearch();
        $search->tenant_id = $tenantId;
        $search->user_id = $userId;
        $search->name = $name;
        $search->setCriteria($criteria);
        $search->notify_in_app = isset($body['notify_in_app']) ? ((bool)$body['notify_in_app'] ? 1 : 0) : 1;
        $search->notify_email_digest = isset($body['notify_email_digest']) ? ((bool)$body['notify_email_digest'] ? 1 : 0) : 0;
        $search->last_scanned_id = isset($body['last_scanned_id']) && is_numeric($body['last_scanned_id']) ? (int)$body['last_scanned_id'] : 0;
        $search->setStatus(\App\Domain\Enums\SavedSearchStatus::ACTIVE);
        $search->revision = 1;

        $this->repo->createSearch($search);

        return $this->jsonResponse([
            'id' => $search->id,
            'name' => $search->name,
            'message' => __('search_engine.saved_search_created'),
            'revision' => $search->revision,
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
                'message' => __('search_engine.saved_search_feature_disabled'),
            ], 403);
        }

        $search = $this->repo->findSearch($id, $userId, $tenantId);
        if (!$search) {
            return $this->jsonResponse([
                'error' => 'not_found',
                'message' => __('search_engine.saved_search_not_found'),
            ], 404);
        }

        $matches = $this->repo->listMatches($id, $tenantId);

        return $this->jsonResponse([
            'search' => [
                'id' => $search->id,
                'name' => $search->name,
                'criteria' => $search->getCriteria(),
                'notify_in_app' => $search->notify_in_app === 1,
                'notify_email_digest' => $search->notify_email_digest === 1,
                'status' => $search->getStatus()->toLegacyString(),
                'revision' => $search->revision,
                'created_at' => $search->created_at,
                'updated_at' => $search->updated_at,
            ],
            'matches' => $matches,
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
                'message' => __('search_engine.saved_search_feature_disabled'),
            ], 403);
        }

        $search = $this->repo->findSearch($id, $userId, $tenantId);
        if (!$search) {
            return $this->jsonResponse([
                'error' => 'not_found',
                'message' => __('search_engine.saved_search_not_found'),
            ], 404);
        }

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $expectedRev = isset($body['revision']) && is_numeric($body['revision']) ? (int)$body['revision'] : null;

        if ($expectedRev !== null && $expectedRev < $search->revision) {
            return $this->jsonResponse([
                'error' => 'revision_conflict',
                'message' => __('search_engine.saved_search_revision_conflict'),
                'current_search' => [
                    'id' => $search->id,
                    'name' => $search->name,
                    'revision' => $search->revision,
                ],
            ], 409);
        }

        if (isset($body['name'])) {
            $name = trim((string)$body['name']);
            if ($name === '') {
                return $this->jsonResponse([
                    'error' => 'validation_error',
                    'message' => __('validation.required', ['field' => 'name']),
                ], 422);
            }
            $search->name = $name;
        }

        if (isset($body['criteria']) && is_array($body['criteria'])) {
            $search->setCriteria($body['criteria']);
        }
        if (isset($body['notify_in_app'])) {
            $search->notify_in_app = (bool)$body['notify_in_app'] ? 1 : 0;
        }
        if (isset($body['notify_email_digest'])) {
            $search->notify_email_digest = (bool)$body['notify_email_digest'] ? 1 : 0;
        }
        if (isset($body['status']) && in_array($body['status'], ['active', 'paused', 'disabled'], true)) {
            $search->setStatus((string)$body['status']);
        }

        $search->revision++;
        $this->repo->updateSearch($search);

        return $this->jsonResponse([
            'id' => $search->id,
            'name' => $search->name,
            'revision' => $search->revision,
            'message' => __('search_engine.saved_search_updated'),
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
                'message' => __('search_engine.saved_search_feature_disabled'),
            ], 403);
        }

        $deleted = $this->repo->deleteSearch($id, $userId, $tenantId);
        if (!$deleted) {
            return $this->jsonResponse([
                'error' => 'not_found',
                'message' => __('search_engine.saved_search_not_found'),
            ], 404);
        }

        return $this->jsonResponse([
            'message' => __('search_engine.saved_search_deleted'),
        ]);
    }
}
