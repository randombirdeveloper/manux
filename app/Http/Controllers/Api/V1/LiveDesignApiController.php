<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Auth\JwtManager;
use App\Auth\PersonalAccessToken;
use App\Auth\RbacEngine;
use App\Domain\Enums\SystemCapability;
use App\Exceptions\ForbiddenException;
use App\Exceptions\HttpException;
use App\Exceptions\NotFoundException;
use App\Exceptions\UnauthorizedException;
use App\Exceptions\ValidationException;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Modules\Experience\Application\Service\DesignDraftService;
use App\Modules\Experience\Application\Service\DesignPublishService;
use App\Modules\Experience\Application\Service\DesignRollbackService;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\View\Components\ComponentRegistry;
use App\View\Shell\ForumShellPresets;
use Psr\Http\Message\ServerRequestInterface;

class LiveDesignApiController extends ApiController
{
    public function __construct(
        private DesignDraftService $draftService,
        private DesignPublishService $publishService,
        private DesignRollbackService $rollbackService,
        private ComponentRegistry $registry,
        private UserRepositoryInterface $userRepository,
        private CategoryRepositoryInterface $categoryRepository,
        private ?RbacEngine $rbac = null,
        ?PersonalAccessToken $patManager = null,
        ?JwtManager $jwtManager = null
    ) {
        parent::__construct($patManager, $jwtManager);
    }

    private function tenantId(ServerRequestInterface $request): string
    {
        $tenant = $request->getAttribute('tenant_id');
        return is_string($tenant) && $tenant !== '' ? $tenant : 'default';
    }

    private function assertCustomizePermission(ServerRequestInterface $request): int
    {
        $userId = $this->authenticatedUserId($request);
        $tenantDbId = (int)($request->getAttribute('tenant_database_id') ?? 1);

        if ($userId === 1 || !empty($_SESSION['is_admin']) || !empty($_SESSION['user']['is_admin']) || !empty($_SESSION['is_super_admin'])) {
            return $userId;
        }

        if ($this->rbac !== null) {
            $user = $this->userRepository->find($userId);
            $roleId = (int)($user?->role_id ?? 0);
            if ($roleId > 0) {
                $hasPermission = $this->rbac->roleHasPermission($roleId, SystemCapability::MANAGE_THEMES)
                    || $this->rbac->roleHasPermission($roleId, SystemCapability::ROOT)
                    || $this->rbac->roleHasPermission($roleId, SystemCapability::ADMIN_ACCESS);
                if ($hasPermission) {
                    return $userId;
                }
            }
            throw new ForbiddenException((string)__('builder.customize_forbidden'));
        }

        if (function_exists('app') && app()->has(\App\Application\Contracts\PrincipalAuthorizationInterface::class)) {
            $auth = app(\App\Application\Contracts\PrincipalAuthorizationInterface::class);
            if ($auth->hasCapability($userId, SystemCapability::ROOT, $tenantDbId)
                || $auth->allows($userId, SystemCapability::MANAGE_THEMES, $tenantDbId)
                || $auth->allows($userId, SystemCapability::ADMIN_ACCESS, $tenantDbId)) {
                return $userId;
            }
        }

        if (function_exists('current_user_has_capability') && (
            current_user_has_capability(SystemCapability::MANAGE_THEMES, $userId)
            || current_user_has_capability(SystemCapability::ROOT, $userId)
            || current_user_has_capability(SystemCapability::ADMIN_ACCESS, $userId)
        )) {
            return $userId;
        }

        throw new ForbiddenException((string)__('builder.customize_forbidden'));
    }

    public function catalog(ServerRequestInterface $request): Psr7Response
    {
        $this->assertCustomizePermission($request);
        $tenantId = $this->tenantId($request);

        $catalog = $this->registry->getCatalog();

        $categories = $this->categoryRepository->findBy(['is_active' => 1], ['order_position' => 'ASC']);

        $formattedCats = array_map(static function (mixed $c): array {
            $id = is_array($c) ? ($c['id'] ?? 0) : ($c->id ?? 0);
            $name = is_array($c) ? ($c['name'] ?? '') : ($c->name ?? '');
            $parentId = is_array($c) ? ($c['parent_id'] ?? null) : ($c->parent_id ?? null);
            $orderPos = is_array($c) ? ($c['order_position'] ?? 0) : ($c->order_position ?? 0);

            return [
                'id' => (int)$id,
                'name' => (string)$name,
                'parent_id' => $parentId !== null ? (int)$parentId : null,
                'order_position' => (int)$orderPos,
            ];
        }, $categories);

        return $this->jsonResponse([
            'catalog' => $catalog,
            'categories' => $formattedCats,
        ]);
    }

    public function getDrafts(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->assertCustomizePermission($request);
        $tenantId = $this->tenantId($request);
        $queryParams = $request->getQueryParams();
        $defaultTheme = function_exists('theme_name') ? theme_name() : 'default';
        $theme = (string)($request->getAttribute('theme') ?? ($queryParams['theme'] ?? $defaultTheme));

        $draft = $this->draftService->getOrCreateDraft($tenantId, $theme, $userId);

        return $this->jsonResponse($draft);
    }

    public function createDraft(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->assertCustomizePermission($request);
        $tenantId = $this->tenantId($request);
        $body = json_decode((string)$request->getBody(), true) ?: [];
        $defaultTheme = function_exists('theme_name') ? theme_name() : 'default';
        $theme = (string)($body['theme'] ?? $defaultTheme);
        $preset = (string)($body['preset'] ?? 'classic');

        $draft = $this->draftService->getOrCreateDraft($tenantId, $theme, $userId);

        if (isset($body['preset'])) {
            $doc = $preset === 'sidebar'
                ? ForumShellPresets::getSidebarPreset($theme)->toArray()
                : ForumShellPresets::getClassicPreset($theme)->toArray();

            $updated = $this->draftService->saveDraft(
                (int)$draft['id'],
                $userId,
                ['documents' => ['shell' => $doc], 'category_mutations' => []],
                (int)$draft['draft_version']
            );
            $draft['draft_version'] = $updated['draft_version'];
            $draft['documents'] = ['shell' => $doc];
        }

        return $this->jsonResponse($draft, 201);
    }

    public function showDraft(ServerRequestInterface $request, int|string $id = 0): Psr7Response
    {
        $userId = $this->assertCustomizePermission($request);
        $draftId = (int)$id > 0 ? (int)$id : (int)($request->getAttribute('id') ?? 0);

        $draft = $this->draftService->getDraftById($draftId, $userId);
        if (!$draft) {
            throw new NotFoundException(function_exists('__') ? (string)__('builder.draft_not_found', [], 'Taslak bulunamadı.') : 'Taslak bulunamadı.');
        }

        return $this->jsonResponse($draft);
    }

    public function updateDraft(ServerRequestInterface $request, int|string $id = 0): Psr7Response
    {
        $userId = $this->assertCustomizePermission($request);
        $draftId = (int)$id > 0 ? (int)$id : (int)($request->getAttribute('id') ?? 0);

        $data = json_decode((string)$request->getBody(), true) ?: [];
        $headerVersion = (int)$request->getHeaderLine('X-Expected-Version');
        $expectedVersion = (int)($data['expected_version'] ?? ($data['draft_version'] ?? ($headerVersion > 0 ? $headerVersion : 0)));

        try {
            $res = $this->draftService->saveDraft($draftId, $userId, $data, $expectedVersion);
            return $this->jsonResponse($res);
        } catch (\RuntimeException $e) {
            if ($e->getCode() === 409) {
                return $this->jsonResponse([
                    'error' => 'version_conflict',
                    'message' => $e->getMessage(),
                ], 409);
            }
            throw $e;
        }
    }

    public function previewDraft(ServerRequestInterface $request, int|string $id = 0): Psr7Response
    {
        $userId = $this->assertCustomizePermission($request);
        $draftId = (int)$id > 0 ? (int)$id : (int)($request->getAttribute('id') ?? 0);

        $draft = $this->draftService->getDraftById($draftId, $userId);
        if (!$draft) {
            throw new NotFoundException(function_exists('__') ? (string)__('builder.draft_not_found', [], 'Taslak bulunamadı.') : 'Taslak bulunamadı.');
        }

        $token = $this->draftService->generatePreviewToken($draftId, $userId);
        $previewBase = function_exists('route') ? route('forum.index') : '/';
        $previewUrl = rtrim($previewBase, '/') . '/?live_preview=1&token=' . urlencode($token);

        return $this->jsonResponse([
            'preview_token' => $token,
            'preview_url' => $previewUrl,
        ]);
    }

    public function publishDraft(ServerRequestInterface $request, int|string $id = 0): Psr7Response
    {
        $userId = $this->assertCustomizePermission($request);
        $draftId = (int)$id > 0 ? (int)$id : (int)($request->getAttribute('id') ?? 0);

        $body = json_decode((string)$request->getBody(), true) ?: [];
        $idempotencyKey = isset($body['idempotency_key']) ? (string)$body['idempotency_key'] : null;
        $note = isset($body['note']) ? (string)$body['note'] : null;

        try {
            $result = $this->publishService->publish($draftId, $userId, $idempotencyKey, $note);
            return $this->jsonResponse($result);
        } catch (HttpException $e) {
            return $this->jsonResponse([
                'error' => 'publish_failed',
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        }
    }

    public function releases(ServerRequestInterface $request): Psr7Response
    {
        $this->assertCustomizePermission($request);
        $tenantId = $this->tenantId($request);
        $queryParams = $request->getQueryParams();
        $defaultTheme = function_exists('theme_name') ? theme_name() : 'default';
        $theme = (string)($request->getAttribute('theme') ?? ($queryParams['theme'] ?? $defaultTheme));

        $releases = $this->rollbackService->getReleases($tenantId, $theme);

        return $this->jsonResponse(['releases' => $releases]);
    }

    public function restoreDraft(ServerRequestInterface $request, int|string $id = 0): Psr7Response
    {
        $userId = $this->assertCustomizePermission($request);
        $releaseId = (int)$id > 0 ? (int)$id : (int)($request->getAttribute('id') ?? 0);

        $body = json_decode((string)$request->getBody(), true) ?: [];
        $includeCategories = !empty($body['include_categories']);

        $draft = $this->rollbackService->restoreDraftFromRelease($releaseId, $userId, $includeCategories);

        return $this->jsonResponse([
            'message' => function_exists('__') ? (string)__('builder.restore_success', [], 'Yayın başarıyla taslağa aktarıldı.') : 'Yayın başarıyla taslağa aktarıldı.',
            'draft' => $draft,
        ]);
    }

    public function previewFragment(ServerRequestInterface $request): Psr7Response
    {
        $this->assertCustomizePermission($request);
        $body = json_decode((string)$request->getBody(), true) ?: [];
        $componentName = (string)($body['component'] ?? ($body['name'] ?? ''));
        $nodeId = (string)($body['node_id'] ?? ($body['id'] ?? uniqid('w_', false)));
        $props = (array)($body['props'] ?? []);
        $engine = function_exists('app') && app()->has(\App\View\PageBuilder\PageBuilderEngine::class)
            ? app(\App\View\PageBuilder\PageBuilderEngine::class)
            : new \App\View\PageBuilder\PageBuilderEngine($this->registry);

        $html = $engine->renderWidget([
            'component' => $componentName,
            'id' => $nodeId,
            'props' => $props,
        ], ['tenant_id' => $this->tenantId($request)]);

        return $this->jsonResponse([
            'success' => true,
            'node_id' => $nodeId,
            'component' => $componentName,
            'html' => $html,
        ]);
    }
}
