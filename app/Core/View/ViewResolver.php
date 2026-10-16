<?php

declare(strict_types=1);

namespace App\Core\View;

use App\Core\Features\FeatureAvailabilityInterface;
use App\Security\PathSanitizer;
use App\View\ThemeManager;

final class ViewResolver
{
    private ViewRegistry $registry;

    private static array $knownPluginAliases = [];

    public function __construct(?ViewRegistry $registry = null)
    {
        $this->registry = $registry ?? ViewRegistry::getDefaultInstance();
    }

    public static function registerKnownAlias(string $alias, string $pluginId): void
    {
        self::$knownPluginAliases[$alias] = $pluginId;
    }

    public function isPluginView(string $view): bool
    {
        if (str_starts_with($view, 'plugin.') && str_contains($view, '::')) {
            return true;
        }

        if ($this->registry->getSourceByAlias($view) !== null) {
            return true;
        }

        return isset(self::$knownPluginAliases[$view]);
    }

    public function resolve(string $view, ThemeManager $themeManager): string
    {
        $pluginId = null;
        $relativeView = null;
        $source = null;

        if (str_starts_with($view, 'plugin.') && str_contains($view, '::')) {
            $parts = explode('::', $view, 2);
            $namespace = $parts[0];
            $relativeView = $parts[1] ?? '';
            $pluginId = substr($namespace, strlen('plugin.'));
            $source = $this->registry->getSourceByNamespace($namespace);

            if ($source === null || $this->isPluginExplicitlyDetached($pluginId)) {
                throw new PluginViewUnavailableException($view, $pluginId);
            }
        } else {
            $source = $this->registry->getSourceByAlias($view);
            if ($source !== null) {
                $pluginId = $source->getPluginId();
                if ($this->isPluginExplicitlyDetached($pluginId)) {
                    throw new PluginViewUnavailableException($view, $pluginId);
                }
                $relativeView = $this->deriveRelativeView($view, $source);
            } elseif (isset(self::$knownPluginAliases[$view])) {
                $pluginId = self::$knownPluginAliases[$view];
                throw new PluginViewUnavailableException($view, $pluginId);
            }
        }

        if ($source === null || $pluginId === null || $relativeView === null) {
            throw new PluginViewUnavailableException($view, $pluginId);
        }

        $activeTheme = PathSanitizer::sanitizeFilename($themeManager->getActiveTheme());
        $parentTheme = method_exists($themeManager, 'getParentTheme') ? $themeManager->getParentTheme($activeTheme) : null;
        $safeRelative = PathSanitizer::sanitizePath($relativeView);
        $safeView = PathSanitizer::sanitizePath($view);
        $systemView = str_starts_with($safeRelative, 'admin/') || str_starts_with($safeView, 'admin/');
        $activeDirectory = $themeManager->resolveThemeDirectory($activeTheme);
        if ($activeDirectory !== null && !$systemView) {
            $candidate = "{$activeDirectory}/templates/plugins/{$pluginId}/{$safeRelative}.twig";
            if (is_file($candidate)) {
                return $candidate;
            }
            $candidate = "{$activeDirectory}/templates/{$safeView}.twig";
            if (is_file($candidate)) {
                return $candidate;
            }
            if ($activeTheme === \App\View\Theme\ThemeManifest::BASE_SLUG) {
                foreach ([
                    "{$activeDirectory}/plugins/{$pluginId}/{$safeRelative}.twig",
                    "{$activeDirectory}/{$safeView}.twig",
                    "{$activeDirectory}/plugins/{$pluginId}/{$safeRelative}.php",
                    "{$activeDirectory}/{$safeView}.php",
                ] as $candidate) {
                    if (is_file($candidate)) {
                        return $candidate;
                    }
                }
            }
        }

        if (!$systemView && $parentTheme !== null && $activeTheme !== $parentTheme) {
            $parentDirectory = $themeManager->resolveThemeDirectory($parentTheme);
            if ($parentDirectory !== null) {
                foreach ([
                    "{$parentDirectory}/templates/plugins/{$pluginId}/{$safeRelative}.twig",
                    "{$parentDirectory}/plugins/{$pluginId}/{$safeRelative}.twig",
                    "{$parentDirectory}/plugins/{$pluginId}/{$safeRelative}.php",
                    "{$parentDirectory}/{$safeView}.twig",
                    "{$parentDirectory}/{$safeView}.php",
                ] as $candidate) {
                    if (is_file($candidate)) {
                        return $candidate;
                    }
                }
            }
        }

        foreach ([
            $source->getDirectory() . "/{$safeRelative}.twig",
            $source->getDirectory() . "/{$safeRelative}.php",
        ] as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        throw new PluginViewUnavailableException($view, $pluginId);
    }

    private function isPluginExplicitlyDetached(string $pluginId): bool
    {
        $container = \App\Core\Container::getInstance();
        $hasRuntime = $container !== null && (
            $container->has(\Framework\Contracts\Extension\ExtensionFeatureAvailabilityInterface::class)
            || $container->has(\Framework\Contracts\Extension\ExtensionRuntimeInterface::class)
            || $container->has(\Framework\Contracts\Extension\CompiledRuntimeSnapshot::class)
        );
        if ($hasRuntime && function_exists('extension_active')) {
            return !extension_active($pluginId);
        }

        if (function_exists('app') && app()->has(FeatureAvailabilityInterface::class)) {
            return !app(FeatureAvailabilityInterface::class)->isFeatureActive($pluginId);
        }

        return false;
    }

    private function deriveRelativeView(string $alias, ViewSource $source): string
    {
        $dir = $source->getDirectory();
        $base = PathSanitizer::sanitizePath($alias);
        if (file_exists($dir . "/{$base}.twig")) {
            return $base;
        }
        if (file_exists($dir . "/{$base}.php")) {
            return $base;
        }

        $parts = explode('/', $base);
        $last = end($parts);

        if (file_exists($dir . "/admin/{$last}.twig") || file_exists($dir . "/admin/{$last}.php")) {
            return 'admin/' . $last;
        }

        if (file_exists($dir . "/{$last}.twig") || file_exists($dir . "/{$last}.php")) {
            return $last;
        }

        return $base;
    }
}
