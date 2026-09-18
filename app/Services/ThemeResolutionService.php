<?php

declare(strict_types=1);

namespace App\Services;

use App\Application\Services\ForumLayoutSettingsService;
use App\Domain\ValueObjects\ForumLayoutContext;
use App\Domain\ValueObjects\ForumLayoutMode;
use App\Modules\Experience\Domain\Repository\UserThemePreferenceRepositoryInterface;
use App\View\ThemeCustomizer;
use App\View\ThemeManager;

class ThemeResolutionService
{
    public function __construct(
        private readonly ?ThemeManager $themeManager = null,
        private readonly ?ThemeCustomizer $themeCustomizer = null,
        private readonly ?UserThemePreferenceRepositoryInterface $userPrefs = null,
        private readonly ?ForumLayoutSettingsService $layoutSettingsService = null
    ) {
    }

    public function resolveTheme(string $tenantId = 'default', ?int $userId = null): string
    {
        $themeManager = $this->themeManager ?? (function_exists('app') && app()->has(ThemeManager::class) ? app(ThemeManager::class) : new ThemeManager());
        return $themeManager->getActiveTheme();
    }

    public function resolveMode(string $tenantId = 'default', ?int $userId = null): string
    {
        $cookieMode = $_COOKIE['theme_mode'] ?? null;
        if (is_string($cookieMode)) {
            $cleanCookieMode = strtolower(trim($cookieMode));
            if (in_array($cleanCookieMode, ['dark', 'light'], true)) {
                return $cleanCookieMode;
            }
        }

        $themeName = $this->resolveTheme($tenantId, $userId);

        if ($userId !== null && $userId > 0) {
            $userPrefsRepo = $this->userPrefs ?? (function_exists('app') && app()->has(UserThemePreferenceRepositoryInterface::class) ? app(UserThemePreferenceRepositoryInterface::class) : null);
            if ($userPrefsRepo !== null) {
                $prefs = $userPrefsRepo->getPreferences($userId, $tenantId, $themeName);
                if (!empty($prefs['mode']) && in_array($prefs['mode'], ['dark', 'light'], true)) {
                    return (string)$prefs['mode'];
                }
            }
        }

        $customizer = $this->themeCustomizer ?? (function_exists('app') && app()->has(ThemeCustomizer::class) ? app(ThemeCustomizer::class) : null);
        if ($customizer !== null) {
            $customs = $customizer->getCustomizations($themeName, $tenantId, 'theme');
            if (!empty($customs['theme']['mode'])) {
                return (string)$customs['theme']['mode'];
            }
        }

        return 'dark';
    }

    public function resolvePostbitOrientation(string $tenantId = 'default', ?int $userId = null): string
    {
        $themeName = $this->resolveTheme($tenantId, $userId);
        $customizer = $this->themeCustomizer ?? (function_exists('app') && app()->has(ThemeCustomizer::class) ? app(ThemeCustomizer::class) : null);
        $customs = $customizer !== null ? $customizer->getCustomizations($themeName, $tenantId, 'postbit') : [];
        $defaultOrientation = (string)($customs['postbit']['orientation'] ?? 'horizontal');

        $allowOverride = !isset($customs['postbit']['user_override_allowed']) || $customs['postbit']['user_override_allowed'] === '1' || $customs['postbit']['user_override_allowed'] === true;

        if ($allowOverride && $userId !== null && $userId > 0) {
            $userPrefsRepo = $this->userPrefs ?? (function_exists('app') && app()->has(UserThemePreferenceRepositoryInterface::class) ? app(UserThemePreferenceRepositoryInterface::class) : null);
            if ($userPrefsRepo !== null) {
                $prefs = $userPrefsRepo->getPreferences($userId, $tenantId, $themeName);
                if (!empty($prefs['postbit_orientation']) && in_array($prefs['postbit_orientation'], ['horizontal', 'vertical'], true)) {
                    return (string)$prefs['postbit_orientation'];
                }
            }
        }

        return $defaultOrientation;
    }

    public function resolveLayout(string $tenantId = 'default', ?string $themeName = null): ForumLayoutMode
    {
        $resolvedTheme = $themeName ?? $this->resolveTheme($tenantId);
        $themeManager = $this->themeManager ?? (function_exists('app') && app()->has(ThemeManager::class) ? app(ThemeManager::class) : new ThemeManager());
        $themeConfig = $themeManager->getThemeConfig($resolvedTheme);
        $supports = $themeConfig['supports'] ?? [];
        if (!in_array('sidebar-layout', $supports, true)) {
            return ForumLayoutMode::Classic;
        }

        $get = $_GET ?? ($GLOBALS['_GET'] ?? []);
        if (isset($get['live_preview']) && $get['live_preview'] === '1' && !empty($get['token']) && is_string($get['token'])) {
            $draftService = function_exists('app') && app()->has(\App\Modules\Experience\Application\Service\DesignDraftService::class)
                ? app(\App\Modules\Experience\Application\Service\DesignDraftService::class)
                : new \App\Modules\Experience\Application\Service\DesignDraftService();
            $tokenData = $draftService->validatePreviewToken((string)$get['token']);
            if ($tokenData !== null) {
                $draft = $draftService->getDraftById($tokenData['draft_id'], $tokenData['user_id']);
                $layoutMode = $draft['documents']['shell']['props']['layout_mode'] ?? null;
                if ($layoutMode === 'sidebar') {
                    return ForumLayoutMode::Sidebar;
                }
                if ($layoutMode === 'classic') {
                    return ForumLayoutMode::Classic;
                }
            }
        }

        $previewMode = $get['preview_layout'] ?? ($_SESSION['forum_layout_preview'] ?? null);
        if (is_string($previewMode) && ($previewMode === 'classic' || $previewMode === 'sidebar')) {
            $previewEnum = ForumLayoutMode::tryFrom($previewMode);
            if ($previewEnum !== null) {
                return $previewEnum;
            }
        }

        $rawCookie = $_COOKIE['forum_layout_mode'] ?? ($_COOKIE['layout_mode'] ?? null);
        if (is_string($rawCookie)) {
            $filteredMode = strtolower(trim($rawCookie));
            if ($filteredMode === 'classic' || $filteredMode === 'sidebar') {
                return ForumLayoutMode::from($filteredMode);
            }
        }

        $service = $this->layoutSettingsService ?? (function_exists('app') && app()->has(ForumLayoutSettingsService::class) ? app(ForumLayoutSettingsService::class) : null);
        if ($service === null) {
            return ForumLayoutMode::Classic;
        }

        return $service->getMode($resolvedTheme, $tenantId);
    }

    public function isPreviewMode(): bool
    {
        $get = $_GET ?? ($GLOBALS['_GET'] ?? []);
        if (isset($get['live_preview']) && $get['live_preview'] === '1' && !empty($get['token'])) {
            return true;
        }

        $previewMode = $get['preview_layout'] ?? ($_SESSION['forum_layout_preview'] ?? null);
        return is_string($previewMode) && ($previewMode === 'classic' || $previewMode === 'sidebar');
    }

    public function getPreviewMode(): ?ForumLayoutMode
    {
        $previewMode = $_GET['preview_layout'] ?? ($_SESSION['forum_layout_preview'] ?? null);
        if (is_string($previewMode) && ($previewMode === 'classic' || $previewMode === 'sidebar')) {
            return ForumLayoutMode::tryFrom($previewMode);
        }

        return null;
    }

    public function resolveLayoutContext(string $tenantId = 'default', ?string $themeName = null): ForumLayoutContext
    {
        $resolvedTheme = $themeName ?? $this->resolveTheme($tenantId);
        $layoutMode = $this->resolveLayout($tenantId, $resolvedTheme);
        $service = $this->layoutSettingsService ?? (function_exists('app') && app()->has(ForumLayoutSettingsService::class) ? app(ForumLayoutSettingsService::class) : null);
        if ($service === null) {
            return new ForumLayoutContext($tenantId, $resolvedTheme, $layoutMode, 1);
        }

        $context = $service->getContext($resolvedTheme, $tenantId);
        if ($context->layout !== $layoutMode) {
            return $context->withMode($layoutMode);
        }

        return $context;
    }
}
