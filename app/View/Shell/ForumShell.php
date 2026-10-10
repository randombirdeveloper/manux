<?php

declare(strict_types=1);

namespace App\View\Shell;

use App\Auth\RbacEngine;
use App\Domain\Enums\UserRole;
use App\Domain\Repositories\ForumShellRepositoryInterface;
use App\Infrastructure\Persistence\DatabaseForumShellRepository;
use App\Modules\Experience\Domain\Model\LayoutDocumentV3;
use App\Services\ThemeResolutionService;

class ForumShell
{
    private ForumShellRepositoryInterface $repository;
    private RbacEngine $rbac;
    private ThemeResolutionService $themeResolver;

    public function __construct(
        ?ForumShellRepositoryInterface $repository = null,
        ?RbacEngine $rbac = null,
        ?ThemeResolutionService $themeResolver = null
    ) {
        $this->repository = $repository ?? (function_exists('app') && app()->has(ForumShellRepositoryInterface::class)
            ? app(ForumShellRepositoryInterface::class)
            : new DatabaseForumShellRepository());
        $this->rbac = $rbac ?? (function_exists('app') && app()->has(RbacEngine::class)
            ? app(RbacEngine::class)
            : new RbacEngine());
        $this->themeResolver = $themeResolver ?? (function_exists('app') && app()->has(ThemeResolutionService::class)
            ? app(ThemeResolutionService::class)
            : new ThemeResolutionService());
    }

    public function getActiveVersion(string $tenantId = 'default', string $theme = 'default'): int
    {
        return $this->repository->getActiveReleaseVersion($tenantId, $theme);
    }

    public function getPreviewTokenData(): ?array
    {
        $get = $_GET ?? ($GLOBALS['_GET'] ?? []);
        if (isset($get['live_preview']) && $get['live_preview'] === '1' && !empty($get['token']) && is_string($get['token'])) {
            $draftService = function_exists('app') && app()->has(\App\Modules\Experience\Application\Service\DesignDraftService::class)
                ? app(\App\Modules\Experience\Application\Service\DesignDraftService::class)
                : new \App\Modules\Experience\Application\Service\DesignDraftService();
            return $draftService->validatePreviewToken((string)$get['token']);
        }
        return null;
    }

    public function resolveShellDocument(string $tenantId = 'default', string $theme = 'default', ?int $userId = null, bool $previewDraft = false): LayoutDocumentV3
    {
        $previewData = $this->getPreviewTokenData();
        if ($previewData !== null) {
            $previewDraft = true;
            $userId = $previewData['user_id'];
            $draftService = function_exists('app') && app()->has(\App\Modules\Experience\Application\Service\DesignDraftService::class)
                ? app(\App\Modules\Experience\Application\Service\DesignDraftService::class)
                : new \App\Modules\Experience\Application\Service\DesignDraftService();
            $draft = $draftService->getDraftById($previewData['draft_id'], $userId);
            if ($draft !== null && !empty($draft['documents']['shell']) && is_array($draft['documents']['shell'])) {
                return LayoutDocumentV3::fromArray($draft['documents']['shell']);
            }
        }

        if ($previewDraft && $userId !== null && $userId > 0) {
            $json = $this->repository->findDraftDocumentsJson($tenantId, $theme, $userId);
            if ($json !== null) {
                $docs = json_decode($json, true);
                if (is_array($docs) && isset($docs['shell']) && is_array($docs['shell'])) {
                    return LayoutDocumentV3::fromArray($docs['shell']);
                }
            }
        }

        $revData = $this->repository->findActiveReleaseShellRevisionDataJson($tenantId, $theme);
        if ($revData !== null) {
            $arr = json_decode($revData, true);
            if (is_array($arr)) {
                return LayoutDocumentV3::fromArray($arr);
            }
        }

        $layoutData = $this->repository->findPageLayoutData($tenantId, $theme, 'shell');
        if ($layoutData !== null) {
            $arr = json_decode($layoutData, true);
            if (is_array($arr)) {
                return LayoutDocumentV3::fromArray($arr);
            }
        }

        $isSidebar = $this->themeResolver->resolveLayout($tenantId)->isSidebar();
        return ForumShellPresets::getPreset($isSidebar ? ForumShellPresets::PRESET_SIDEBAR : ForumShellPresets::PRESET_CLASSIC, $theme);
    }

    private function hasAdminCapability(?int $userId, ?int $roleId): bool
    {
        $session = $_SESSION ?? ($GLOBALS['_SESSION'] ?? []);
        if (!empty($session['is_admin']) || ($session['role'] ?? '') === 'admin' || ($session['user']['role'] ?? '') === 'admin') {
            return true;
        }
        if ($userId !== null && $userId > 0) {
            if (function_exists('current_user_has_capability') && (
                current_user_has_capability(\App\Domain\Enums\SystemCapability::ROOT, $userId)
                || current_user_has_capability(\App\Domain\Enums\SystemCapability::ADMIN_ACCESS, $userId)
            )) {
                return true;
            }
        }
        if ($roleId !== null && $roleId > 0) {
            if ($this->rbac->roleHasPermission($roleId, \App\Domain\Enums\SystemCapability::ROOT)
                || $this->rbac->roleHasPermission($roleId, \App\Domain\Enums\SystemCapability::ADMIN_ACCESS)) {
                return true;
            }
        }
        return false;
    }

    public function canCustomize(?int $userId = null, ?int $roleId = null): bool
    {
        $session = $_SESSION ?? ($GLOBALS['_SESSION'] ?? []);
        if ($userId === null) {
            $userId = (int)($session['user_id'] ?? ($session['user']['id'] ?? ($session['auth_user_id'] ?? (function_exists('current_user_id') ? current_user_id() : 0))));
        }
        if ($userId <= 0) {
            return false;
        }
        if ($this->hasAdminCapability($userId, $roleId)) {
            return true;
        }
        if ($roleId === null || $roleId <= 0) {
            $roleId = (int)($session['role_id'] ?? ($session['user']['role_id'] ?? UserRole::GUEST->value));
        }
        return $this->rbac->roleHasPermission($roleId, \App\Domain\Enums\SystemCapability::MANAGE_THEMES);
    }

    public function canPublish(?int $userId = null, ?int $roleId = null): bool
    {
        if (!$this->canCustomize($userId, $roleId)) {
            return false;
        }
        if ($this->hasAdminCapability($userId, $roleId)) {
            return true;
        }
        $session = $_SESSION ?? ($GLOBALS['_SESSION'] ?? []);
        if ($roleId === null || $roleId <= 0) {
            $roleId = (int)($session['role_id'] ?? ($session['user']['role_id'] ?? UserRole::GUEST->value));
        }
        return $this->rbac->roleHasPermission($roleId, \App\Domain\Enums\SystemCapability::PAGEBUILDER_PUBLISH);
    }

    public function canEditCategory(?int $userId = null, ?int $roleId = null): bool
    {
        $session = $_SESSION ?? ($GLOBALS['_SESSION'] ?? []);
        if ($userId === null) {
            $userId = (int)($session['user_id'] ?? ($session['user']['id'] ?? ($session['auth_user_id'] ?? (function_exists('current_user_id') ? current_user_id() : 0))));
        }
        if ($userId <= 0) {
            return false;
        }
        if ($this->hasAdminCapability($userId, $roleId)) {
            return true;
        }
        if ($roleId === null || $roleId <= 0) {
            $roleId = (int)($session['role_id'] ?? ($session['user']['role_id'] ?? UserRole::GUEST->value));
        }
        return $this->rbac->roleHasPermission($roleId, \App\Domain\Enums\SystemCapability::CATEGORY_EDIT);
    }

    public function isHtmxRequest(): bool
    {
        return !empty($_SERVER['HTTP_HX_REQUEST']) && $_SERVER['HTTP_HX_REQUEST'] === 'true';
    }
}
