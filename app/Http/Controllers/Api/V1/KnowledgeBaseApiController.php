<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Modules\Discovery\Application\Service\KnowledgeBaseService;

final class KnowledgeBaseApiController extends ApiController
{
    private KnowledgeBaseService $service;
    private ?PrincipalAuthorizationInterface $authorization;

    public function __construct(
        ?KnowledgeBaseService $service = null,
        ?PrincipalAuthorizationInterface $authorization = null
    ) {
        $this->service = $service ?? app(KnowledgeBaseService::class);
        $this->authorization = $authorization;
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $tenantAttr = $request->getAttribute('tenant_id', 'default');
        $tenantId = is_scalar($tenantAttr) ? (string)$tenantAttr : 'default';

        if (!$this->service->isFeatureEnabled($tenantId)) {
            return $this->jsonResponse([
                'error' => 'feature_disabled',
                'message' => __('knowledge.feature_disabled'),
            ], 403);
        }

        $params = $request->getQueryParams();
        $categoryId = isset($params['category_id']) && is_numeric($params['category_id']) ? (int)$params['category_id'] : null;
        $locale = isset($params['locale']) ? trim((string)$params['locale']) : null;
        $limit = isset($params['limit']) && is_numeric($params['limit']) ? min(100, max(1, (int)$params['limit'])) : 20;
        $offset = isset($params['offset']) && is_numeric($params['offset']) ? max(0, (int)$params['offset']) : 0;

        $guides = $this->service->listGuides($tenantId, $categoryId, $locale, $limit, $offset);

        return $this->jsonResponse($guides);
    }

    public function show(Psr7Request $request, int $id): Psr7Response
    {
        $tenantAttr = $request->getAttribute('tenant_id', 'default');
        $tenantId = is_scalar($tenantAttr) ? (string)$tenantAttr : 'default';

        if (!$this->service->isFeatureEnabled($tenantId)) {
            return $this->jsonResponse([
                'error' => 'feature_disabled',
                'message' => __('knowledge.feature_disabled'),
            ], 403);
        }

        $guide = $this->service->getGuide($id, $tenantId);
        if (!$guide) {
            return $this->jsonResponse([
                'error' => 'not_found',
                'message' => __('knowledge.guide_not_found'),
            ], 404);
        }

        return $this->jsonResponse($guide);
    }

    public function propose(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantAttr = $request->getAttribute('tenant_id', 'default');
        $tenantId = is_scalar($tenantAttr) ? (string)$tenantAttr : 'default';

        if (!$this->service->isFeatureEnabled($tenantId)) {
            return $this->jsonResponse([
                'error' => 'feature_disabled',
                'message' => __('knowledge.feature_disabled'),
            ], 403);
        }

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $title = isset($body['title']) ? trim((string)$body['title']) : '';
        $bodyContent = isset($body['body']) ? trim((string)$body['body']) : '';
        $categoryId = isset($body['category_id']) && is_numeric($body['category_id']) ? (int)$body['category_id'] : 0;
        $summary = isset($body['summary']) && is_string($body['summary']) ? trim($body['summary']) : null;
        $sourceThreadId = isset($body['source_thread_id']) && is_numeric($body['source_thread_id']) ? (int)$body['source_thread_id'] : null;
        $sourcePostId = isset($body['source_post_id']) && is_numeric($body['source_post_id']) ? (int)$body['source_post_id'] : null;
        $locale = isset($body['locale']) && is_string($body['locale']) ? trim($body['locale']) : 'tr';

        if ($title === '') {
            return $this->jsonResponse([
                'error' => 'validation_error',
                'message' => __('knowledge.validation_title_required'),
            ], 422);
        }
        if ($bodyContent === '') {
            return $this->jsonResponse([
                'error' => 'validation_error',
                'message' => __('knowledge.validation_body_required'),
            ], 422);
        }
        if ($categoryId <= 0) {
            return $this->jsonResponse([
                'error' => 'validation_error',
                'message' => __('knowledge.validation_category_required'),
            ], 422);
        }

        $guideId = $this->service->proposeGuide(
            $tenantId,
            $userId,
            $categoryId,
            $title,
            $bodyContent,
            $summary,
            $sourceThreadId,
            $sourcePostId,
            $locale
        );

        return $this->jsonResponse([
            'id' => $guideId,
            'message' => __('knowledge.propose_success'),
            'status' => 'review',
        ], 201);
    }

    public function adminQueue(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $this->ensureAdminAccess($userId);
        $tenantAttr = $request->getAttribute('tenant_id', 'default');
        $tenantId = is_scalar($tenantAttr) ? (string)$tenantAttr : 'default';

        if (!$this->service->isFeatureEnabled($tenantId)) {
            return $this->jsonResponse([
                'error' => 'feature_disabled',
                'message' => __('knowledge.feature_disabled'),
            ], 403);
        }

        $queue = $this->service->listReviewQueue($tenantId);

        return $this->jsonResponse($queue);
    }

    public function adminReview(Psr7Request $request, int $id): Psr7Response
    {
        $reviewerId = $this->authenticatedUserId($request);
        $this->ensureAdminAccess($reviewerId);
        $tenantAttr = $request->getAttribute('tenant_id', 'default');
        $tenantId = is_scalar($tenantAttr) ? (string)$tenantAttr : 'default';

        if (!$this->service->isFeatureEnabled($tenantId)) {
            return $this->jsonResponse([
                'error' => 'feature_disabled',
                'message' => __('knowledge.feature_disabled'),
            ], 403);
        }

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $action = isset($body['action']) ? trim((string)$body['action']) : '';
        $notes = isset($body['notes']) && is_string($body['notes']) ? trim($body['notes']) : null;

        if (!in_array($action, ['publish', 'reject'], true)) {
            return $this->jsonResponse([
                'error' => 'invalid_action',
                'message' => __('knowledge.invalid_action'),
            ], 422);
        }

        $success = $this->service->reviewGuide($id, $reviewerId, $action, $notes, $tenantId);
        if (!$success) {
            return $this->jsonResponse([
                'error' => 'not_found',
                'message' => __('knowledge.guide_not_found'),
            ], 404);
        }

        $msg = $action === 'publish' ? __('knowledge.guide_published') : __('knowledge.guide_rejected');

        return $this->jsonResponse([
            'id' => $id,
            'status' => $action === 'publish' ? 'published' : 'rejected',
            'message' => $msg,
        ]);
    }

    public function steps(Psr7Request $request, int $id): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $steps = $this->service->getGuideSteps($id, $userId);

        return $this->jsonResponse($steps);
    }

    public function completeStep(Psr7Request $request, int $id, int $stepId): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);

        $success = $this->service->completeGuideStep($userId, $id, $stepId);

        return $this->jsonResponse(['success' => $success]);
    }

    private function ensureAdminAccess(int $userId): void
    {
        $auth = $this->authorization;
        if ($auth === null) {
            $container = \App\Core\Container::getInstance();
            $auth = $container->has(\App\Application\Contracts\PrincipalAuthorizationInterface::class)
                ? $container->get(\App\Application\Contracts\PrincipalAuthorizationInterface::class)
                : null;
        }
        if ($auth === null) {
            throw new \App\Exceptions\ForbiddenException(__('errors.forbidden'));
        }
        $isSuper = $auth->hasCapability($userId, \App\Domain\Enums\SystemCapability::ROOT);
        if (!$isSuper && !$auth->allows($userId, \App\Domain\Enums\SystemCapability::ADMIN_ACCESS) && !$auth->allows($userId, \App\Domain\Enums\SystemCapability::KNOWLEDGE_MANAGE)) {
            throw new \App\Exceptions\ForbiddenException(__('errors.forbidden'));
        }
    }
}
