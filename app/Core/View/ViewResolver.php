<?php

declare(strict_types=1);

namespace App\Core\View;

use App\Plugins\PluginManager;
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
        $parentTheme = 'default';
        $safeRelative = PathSanitizer::sanitizePath($relativeView);
        $safeView = PathSanitizer::sanitizePath($view);
        $themesBase = dirname(__DIR__, 3) . '/themes';

        $candidate1 = "{$themesBase}/{$activeTheme}/plugins/{$pluginId}/{$safeRelative}.php";
        if (file_exists($candidate1)) {
            return $candidate1;
        }

        $candidate2 = "{$themesBase}/{$activeTheme}/{$safeView}.php";
        if (file_exists($candidate2)) {
            return $candidate2;
        }

        if ($activeTheme !== $parentTheme) {
            $candidate3 = "{$themesBase}/{$parentTheme}/plugins/{$pluginId}/{$safeRelative}.php";
            if (file_exists($candidate3)) {
                return $candidate3;
            }

            $candidate4 = "{$themesBase}/{$parentTheme}/{$safeView}.php";
            if (file_exists($candidate4)) {
                return $candidate4;
            }
        }

        $candidate5 = $source->getDirectory() . "/{$safeRelative}.php";
        if (file_exists($candidate5)) {
            return $candidate5;
        }

        throw new PluginViewUnavailableException($view, $pluginId);
    }

    private function isPluginExplicitlyDetached(string $pluginId): bool
    {
        if (function_exists('app') && app()->has(PluginManager::class)) {
            $manager = app(PluginManager::class);
            return !$manager->isAttached($pluginId);
        }

        if (PluginManager::getStaticInstance() !== null) {
            return !PluginManager::getStaticInstance()->isAttached($pluginId);
        }

        return false;
    }

    private function deriveRelativeView(string $alias, ViewSource $source): string
    {
        $dir = $source->getDirectory();
        $base = PathSanitizer::sanitizePath($alias);
        if (file_exists($dir . "/{$base}.php")) {
            return $base;
        }

        $parts = explode('/', $base);
        $last = end($parts);

        if (file_exists($dir . "/admin/{$last}.php")) {
            return 'admin/' . $last;
        }

        if (file_exists($dir . "/{$last}.php")) {
            return $last;
        }

        return $base;
    }
}
