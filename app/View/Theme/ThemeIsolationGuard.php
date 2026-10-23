<?php

declare(strict_types=1);

namespace App\View\Theme;

use App\Core\Isolation\CoreIsolationBoundary;
use App\Core\Isolation\PluginExecutionSandbox;
use App\Enums\IsolationLayer;
use App\Security\PathSanitizer;
use App\View\ThemeManager;
use Throwable;

final class ThemeIsolationGuard
{
    public static function renderWithFallback(
        ThemeManager $themeManager,
        string $resolvedPath,
        ?string $logicalView,
        callable $primaryRenderer,
        callable $fallbackRenderer
    ): string {
        $obLevel = ob_get_level();
        try {
            return (string)$primaryRenderer($resolvedPath);
        } catch (Throwable $e) {
            PluginExecutionSandbox::restoreOutputBuffers($obLevel);
            $activeTheme = $themeManager->getActiveTheme();

            CoreIsolationBoundary::recordFault(
                IsolationLayer::Theme,
                $activeTheme,
                'theme.render:' . ($logicalView ?? basename($resolvedPath)),
                $e,
                false
            );

            if ($e instanceof \Twig\Sandbox\SecurityError) {
                throw $e;
            }

            $baseFallbackPath = self::resolveBaseThemePath($themeManager, $resolvedPath, $logicalView);
            if ($baseFallbackPath !== null && $baseFallbackPath !== $resolvedPath && is_file($baseFallbackPath)) {
                $fallbackObLevel = ob_get_level();
                try {
                    return (string)$fallbackRenderer($baseFallbackPath);
                } catch (Throwable $fallbackError) {
                    PluginExecutionSandbox::restoreOutputBuffers($fallbackObLevel);
                    CoreIsolationBoundary::recordFault(
                        IsolationLayer::Theme,
                        ThemeManifest::BASE_SLUG,
                        'theme.fallback_render:' . ($logicalView ?? basename($baseFallbackPath)),
                        $fallbackError,
                        false
                    );
                }
            }

            return '';
        }
    }

    public static function resolveContextWithFallback(ThemeManager $themeManager, callable $resolver): array
    {
        try {
            $result = $resolver();
            if (is_array($result)) {
                return $result;
            }
        } catch (Throwable $e) {
            CoreIsolationBoundary::recordFault(
                IsolationLayer::Theme,
                $themeManager->getActiveTheme(),
                'theme.context_resolve',
                $e,
                false
            );
        }

        return [
            'slug' => ThemeManifest::BASE_SLUG,
            'locale' => 'en',
            'rtl' => false,
            'preview' => false,
            'tokens' => [],
            'cssVariables' => '',
            'settings' => [],
        ];
    }

    public static function resolveBaseThemePath(
        ThemeManager $themeManager,
        string $failedPath,
        ?string $logicalView = null
    ): ?string {
        $baseManifest = $themeManager->getThemeManifest(ThemeManifest::BASE_SLUG);
        if ($baseManifest === null) {
            return null;
        }

        $candidates = [];
        if ($logicalView !== null && trim($logicalView) !== '') {
            $safeView = PathSanitizer::sanitizePath($logicalView);
            $candidates[] = $baseManifest->templateDirectory() . "/{$safeView}.twig";
            $candidates[] = $baseManifest->basePath . "/{$safeView}.twig";
            $candidates[] = $baseManifest->templateDirectory() . "/{$safeView}.php";
            $candidates[] = $baseManifest->basePath . "/{$safeView}.php";
        }

        $normalizedFailed = str_replace('\\', '/', $failedPath);
        if (preg_match('#/themes/[^/]+/(?:templates/)?(.+)$#', $normalizedFailed, $matches) === 1) {
            $relative = ltrim($matches[1], '/');
            $candidates[] = $baseManifest->templateDirectory() . "/{$relative}";
            $candidates[] = $baseManifest->basePath . "/{$relative}";
        }

        foreach (array_unique($candidates) as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }
}
