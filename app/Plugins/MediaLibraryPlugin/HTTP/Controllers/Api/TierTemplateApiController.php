<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\HTTP\Controllers\Api;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Plugins\MediaLibraryPlugin\Application\Services\MediaPolicyService;
use App\Plugins\MediaLibraryPlugin\Application\Services\TierTemplateService;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaTierTemplate;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaTierTemplateRepositoryInterface;
use Throwable;

class TierTemplateApiController
{
    public function __construct(
        private TierTemplateService $templateService,
        private MediaTierTemplateRepositoryInterface $templateRepo,
        private MediaPolicyService $policyService
    ) {
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $params = $request->getQueryParams();
        $page = max(1, (int)($params['page'] ?? 1));
        $perPage = min(50, max(1, (int)($params['per_page'] ?? 20)));

        $templates = $this->templateRepo->getCatalog($tenantId, $page, $perPage, $params);
        $total = $this->templateRepo->countCatalog($tenantId, $params);

        return $this->json([
            'templates' => array_map(fn ($t) => $this->formatTemplate($t), $templates),
            'total' => $total,
            'page' => $page,
        ]);
    }

    public function show(Psr7Request $request): Psr7Response
    {
        $id = (int)($request->getAttribute('id') ?? ($request->getQueryParams()['id'] ?? 0));
        $template = $this->templateRepo->findById($id);
        if ($template === null) {
            return $this->json(['error' => __('media.errors.template_not_found')], 404);
        }

        $viewer = $_SESSION['user'] ?? null;
        $viewerId = $viewer !== null ? (int)$viewer['id'] : 0;
        $viewerRoleId = $viewer !== null ? (int)$viewer['role_id'] : null;

        if (!$this->policyService->canViewTierTemplate($viewerId, $viewerRoleId, $template)) {
            return $this->json(['error' => __('media.errors.unauthorized')], 403);
        }

        return $this->json(['template' => $this->formatTemplate($template)]);
    }

    public function create(Psr7Request $request): Psr7Response
    {
        $user = $_SESSION['user'] ?? null;
        if ($user === null) {
            return $this->json(['error' => __('media.errors.unauthorized')], 401);
        }

        $body = $request->getParsedBody();
        $title = trim((string)($body['title'] ?? ''));
        $slug = trim((string)($body['slug'] ?? ''));
        if ($slug === '') {
            $slug = 'template-' . time();
        }
        $description = !empty($body['description']) ? (string)$body['description'] : null;
        $category = (string)($body['category'] ?? 'anime');
        $defaultTiers = isset($body['default_tiers']) && is_array($body['default_tiers']) ? $body['default_tiers'] : [];
        $entryPool = isset($body['entry_pool']) && is_array($body['entry_pool']) ? $body['entry_pool'] : [];
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');

        try {
            $template = $this->templateService->create(
                (int)$user['id'],
                $title,
                $slug,
                $description,
                $category,
                $defaultTiers,
                $entryPool,
                $tenantId
            );

            return $this->json([
                'success' => true,
                'template' => $this->formatTemplate($template),
            ]);
        } catch (Throwable $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }
    }

    public function update(Psr7Request $request): Psr7Response
    {
        $user = $_SESSION['user'] ?? null;
        if ($user === null) {
            return $this->json(['error' => __('media.errors.unauthorized')], 401);
        }

        $id = (int)($request->getAttribute('id') ?? ($request->getQueryParams()['id'] ?? 0));
        $template = $this->templateRepo->findById($id);
        if ($template === null) {
            return $this->json(['error' => __('media.errors.template_not_found')], 404);
        }

        if (!$this->policyService->canManageTierTemplate((int)$user['id'], (int)$user['role_id'], $template)) {
            return $this->json(['error' => __('media.errors.unauthorized')], 403);
        }

        $body = (array)($request->getParsedBody() ?? []);

        try {
            $updated = $this->templateService->update((int)$user['id'], $id, $body);
            return $this->json([
                'success' => true,
                'template' => $this->formatTemplate($updated),
            ]);
        } catch (Throwable $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }
    }

    public function submit(Psr7Request $request): Psr7Response
    {
        $user = $_SESSION['user'] ?? null;
        if ($user === null) {
            return $this->json(['error' => __('media.errors.unauthorized')], 401);
        }

        $id = (int)($request->getAttribute('id') ?? ($request->getQueryParams()['id'] ?? 0));
        $template = $this->templateRepo->findById($id);
        if ($template === null) {
            return $this->json(['error' => __('media.errors.template_not_found')], 404);
        }

        if (!$this->policyService->canManageTierTemplate((int)$user['id'], (int)$user['role_id'], $template)) {
            return $this->json(['error' => __('media.errors.unauthorized')], 403);
        }

        try {
            $submitted = $this->templateService->submitForApproval((int)$user['id'], $id);
            return $this->json([
                'success' => true,
                'template' => $this->formatTemplate($submitted),
            ]);
        } catch (Throwable $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }
    }

    public function approve(Psr7Request $request): Psr7Response
    {
        $user = $_SESSION['user'] ?? null;
        if ($user === null) {
            return $this->json(['error' => __('media.errors.unauthorized')], 401);
        }

        if (!$this->policyService->canReviewTierTemplate((int)$user['id'], (int)$user['role_id'])) {
            return $this->json(['error' => __('media.errors.unauthorized')], 403);
        }

        $id = (int)($request->getAttribute('id') ?? ($request->getQueryParams()['id'] ?? 0));
        $template = $this->templateRepo->findById($id);
        if ($template === null) {
            return $this->json(['error' => __('media.errors.template_not_found')], 404);
        }

        try {
            $approved = $this->templateService->approve((int)$user['id'], $id);
            return $this->json([
                'success' => true,
                'template' => $this->formatTemplate($approved),
            ]);
        } catch (Throwable $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }
    }

    public function reject(Psr7Request $request): Psr7Response
    {
        $user = $_SESSION['user'] ?? null;
        if ($user === null) {
            return $this->json(['error' => __('media.errors.unauthorized')], 401);
        }

        if (!$this->policyService->canReviewTierTemplate((int)$user['id'], (int)$user['role_id'])) {
            return $this->json(['error' => __('media.errors.unauthorized')], 403);
        }

        $id = (int)($request->getAttribute('id') ?? ($request->getQueryParams()['id'] ?? 0));
        $template = $this->templateRepo->findById($id);
        if ($template === null) {
            return $this->json(['error' => __('media.errors.template_not_found')], 404);
        }

        $body = (array)($request->getParsedBody() ?? []);
        $reason = (string)($body['reason'] ?? ($body['rejection_reason'] ?? ''));

        try {
            $rejected = $this->templateService->reject((int)$user['id'], $id, $reason);
            return $this->json([
                'success' => true,
                'template' => $this->formatTemplate($rejected),
            ]);
        } catch (Throwable $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }
    }

    public function delete(Psr7Request $request): Psr7Response
    {
        $user = $_SESSION['user'] ?? null;
        if ($user === null) {
            return $this->json(['error' => __('media.errors.unauthorized')], 401);
        }

        $id = (int)($request->getAttribute('id') ?? ($request->getQueryParams()['id'] ?? 0));
        $template = $this->templateRepo->findById($id);
        if ($template === null) {
            return $this->json(['error' => __('media.errors.template_not_found')], 404);
        }

        if (!$this->policyService->canManageTierTemplate((int)$user['id'], (int)$user['role_id'], $template)) {
            return $this->json(['error' => __('media.errors.unauthorized')], 403);
        }

        try {
            $this->templateService->delete((int)$user['id'], $id);
            return $this->json(['success' => true]);
        } catch (Throwable $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }
    }

    private function formatTemplate(MediaTierTemplate $t): array
    {
        return [
            'id' => $t->getId(),
            'created_by' => $t->getCreatedBy(),
            'title' => $t->getTitle(),
            'slug' => $t->getSlug(),
            'description' => $t->getDescription(),
            'category' => $t->getCategory(),
            'default_tiers' => $t->getDefaultTiers(),
            'entry_pool' => $t->getEntryPool(),
            'status' => $t->getStatus()->value,
            'status_label' => $t->getStatus()->label(),
            'rejection_reason' => $t->getRejectionReason(),
            'usage_count' => $t->getUsageCount(),
            'created_at' => $t->getCreatedAt(),
            'updated_at' => $t->getUpdatedAt(),
        ];
    }

    private function json(array $data, int $status = 200): Psr7Response
    {
        return new Psr7Response($status, [
            'Content-Type' => 'application/json; charset=utf-8',
        ], json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}');
    }
}
