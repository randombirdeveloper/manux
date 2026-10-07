<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Localization\LocalizationPolicyCommandService;
use App\Application\Admin\Localization\LocalizationPolicyQueryService;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\LanguageManager;
use App\I18n\Translator;
use App\Security\SuperAdminGuard;

class AdminLocalizationController extends AbstractAdminController
{
    public function __construct(
        private readonly LocalizationPolicyQueryService $queryService,
        private readonly LocalizationPolicyCommandService $commandService,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $currentPolicy = $this->queryService->getPolicyForTenant($tenantId);
        $preview = $this->queryService->generatePreview($currentPolicy->toArray(), $tenantId);

        $languageManager = LanguageManager::getInstance();
        $supportedLanguages = $languageManager->getLanguages();

        $queryParams = $request->getQueryParams();
        $successMessage = $queryParams['success'] ?? null;
        $errorMessage = $queryParams['error'] ?? null;

        return $this->render('admin/localization/index', [
            'pageTitle' => $this->trans('admin.modules.localization.title'),
            'activeRoute' => 'localization',
            'policy' => $currentPolicy,
            'preview' => $preview,
            'supportedLanguages' => $supportedLanguages,
            'timezones' => timezone_identifiers_list(),
            'successMessage' => $successMessage,
            'errorMessage' => $errorMessage,
        ]);
    }

    public function preview(Psr7Request $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $body = $this->getRequestBody($request);
        $preview = $this->queryService->generatePreview($body, $tenantId);

        $status = $preview['is_valid'] ? 200 : 422;
        return $this->json($preview, $status);
    }

    public function update(Psr7Request $request): Psr7Response
    {
        $userId = $this->getAuthenticatedUserId($request);
        $roleId = $this->getAuthenticatedRoleId($request);
        if (!SuperAdminGuard::isSuperAdmin($userId, $roleId)) {
            $isJson = str_contains($request->getHeaderLine('Accept'), 'application/json');
            if ($isJson) {
                return $this->json(['message' => $this->trans('admin.modules.localization.unauthorized_super_admin')], 403);
            }
            return $this->redirect(route('admin.localization.index') . '?error=' . urlencode($this->trans('admin.modules.localization.unauthorized_super_admin')));
        }

        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $body = $this->getRequestBody($request);
        $expectedRevision = (int)($body['revision'] ?? 1);

        $result = $this->commandService->savePolicy($tenantId, $body, $expectedRevision, $userId);

        $isJson = str_contains($request->getHeaderLine('Accept'), 'application/json');

        if (!empty($result['conflict'])) {
            if ($isJson) {
                return $this->json($result, 409);
            }
            return $this->redirect(route('admin.localization.index') . '?error=' . urlencode($result['message']));
        }

        if (empty($result['success'])) {
            if ($isJson) {
                return $this->json($result, 422);
            }
            return $this->redirect(route('admin.localization.index') . '?error=' . urlencode($this->trans('admin.modules.localization.validation_error')));
        }

        if ($isJson) {
            return $this->json($result, 200);
        }

        return $this->redirect(route('admin.localization.index') . '?success=' . urlencode($this->trans('admin.modules.localization.saved_success')));
    }

    public function restore(Psr7Request $request): Psr7Response
    {
        $userId = $this->getAuthenticatedUserId($request);
        $roleId = $this->getAuthenticatedRoleId($request);
        if (!SuperAdminGuard::isSuperAdmin($userId, $roleId)) {
            return $this->json(['message' => $this->trans('admin.modules.localization.unauthorized')], 403);
        }

        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $body = $this->getRequestBody($request);
        $targetRevision = (int)($body['target_revision'] ?? 1);
        $expectedRevision = (int)($body['revision'] ?? 1);

        $result = $this->commandService->restoreRevision($tenantId, $targetRevision, $expectedRevision, $userId);
        $status = !empty($result['conflict']) ? 409 : (!empty($result['success']) ? 200 : 422);

        return $this->json($result, $status);
    }
}
