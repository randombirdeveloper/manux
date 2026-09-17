<?php

declare(strict_types=1);

namespace App\View\Shell;

use App\Auth\RbacEngine;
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

    public function resolveShellDocument(string $tenantId = 'default', string $theme = 'default', ?int $userId = null, bool $previewDraft = false): LayoutDocumentV3
    {
        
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

    public function canCustomize(?int $userId = null, ?int $roleId = null): bool
    {
        if ($userId === null && isset($GLOBALS['_SESSION']['user_id'])) {
            $userId = (int)$GLOBALS['_SESSION']['user_id'];
        }
        if ($userId === null || $userId <= 0) {
            return false;
        }
        if ($roleId === null && isset($GLOBALS['_SESSION']['role_id'])) {
            $roleId = (int)$GLOBALS['_SESSION']['role_id'];
        }
        $roleId = $roleId ?? 2; 
        return $this->rbac->roleHasPermission($roleId, 'theme.customize');
    }

    public function canPublish(?int $userId = null, ?int $roleId = null): bool
    {
        if (!$this->canCustomize($userId, $roleId)) {
            return false;
        }
        if ($roleId === null && isset($GLOBALS['_SESSION']['role_id'])) {
            $roleId = (int)$GLOBALS['_SESSION']['role_id'];
        }
        $roleId = $roleId ?? 2;
        return $this->rbac->roleHasPermission($roleId, 'theme.pagebuilder.publish');
    }

    public function canEditCategory(?int $userId = null, ?int $roleId = null): bool
    {
        if ($userId === null && isset($GLOBALS['_SESSION']['user_id'])) {
            $userId = (int)$GLOBALS['_SESSION']['user_id'];
        }
        if ($userId === null || $userId <= 0) {
            return false;
        }
        if ($roleId === null && isset($GLOBALS['_SESSION']['role_id'])) {
            $roleId = (int)$GLOBALS['_SESSION']['role_id'];
        }
        $roleId = $roleId ?? 2;
        return $this->rbac->roleHasPermission($roleId, 'category.edit');
    }

    public function isHtmxRequest(): bool
    {
        return !empty($_SERVER['HTTP_HX_REQUEST']) && $_SERVER['HTTP_HX_REQUEST'] === 'true';
    }
}
