<?php

declare(strict_types=1);

namespace App\Services;

use App\Modules\Experience\Domain\Repository\UserThemePreferenceRepositoryInterface;
use App\View\ThemeCustomizer;
use App\View\ThemeManager;

class ThemeResolutionService
{
    public function __construct(
        private readonly ?ThemeManager $themeManager = null,
        private readonly ?ThemeCustomizer $themeCustomizer = null,
        private readonly ?UserThemePreferenceRepositoryInterface $userPrefs = null
    ) {
    }

    public function resolveTheme(string $tenantId = 'default', ?int $userId = null): string
    {
        $themeManager = $this->themeManager ?? (function_exists('app') && app()->has(ThemeManager::class) ? app(ThemeManager::class) : new ThemeManager());
        return $themeManager->getActiveTheme();
    }

    public function resolveMode(string $tenantId = 'default', ?int $userId = null): string
    {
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
}
