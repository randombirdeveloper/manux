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

        if (str_starts_with($view, 'plugins/')) {
            $parts = explode('/', substr($view, strlen('plugins/')), 2);
            $candidatePluginId = $parts[0] ?? '';
            if ($candidatePluginId !== '' && $this->registry->getSourceByNamespace('plugin.' . $candidatePluginId) !== null) {
                return true;
            }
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
            $source = $this->registry->getSourceByNamespace($namespace);
            $pluginId = $source !== null ? $source->getPluginId() : substr($namespace, strlen('plugin.'));

            if ($source === null || $this->isPluginExplicitlyDetached($pluginId)) {
                throw new PluginViewUnavailableException($view, $pluginId);
            }
        } elseif (str_starts_with($view, 'plugins/')) {
            $parts = explode('/', substr($view, strlen('plugins/')), 2);
            $candidatePluginId = $parts[0] ?? '';
            $candidateRelative = $parts[1] ?? '';
            $source = $candidatePluginId !== '' ? $this->registry->getSourceByNamespace('plugin.' . $candidatePluginId) : null;
            if ($source !== null) {
                $pluginId = $source->getPluginId();
                $relativeView = $candidateRelative;
                if ($this->isPluginExplicitlyDetached($pluginId)) {
                    throw new PluginViewUnavailableException($view, $pluginId);
                }
            }
        }

        if ($source === null) {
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
        $parentTheme = $themeManager->getParentTheme($activeTheme);
        $resolved = $themeManager->getCascadeResolver()->resolvePluginTemplate(
            pluginId: $pluginId,
            relativeView: $relativeView,
            fullView: $view,
            sourceDirectory: $source->getDirectory(),
            activeTheme: $activeTheme,
            parentTheme: $parentTheme
        );

        if ($resolved !== null) {
            return $resolved;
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

        if ($container !== null && $container->has(FeatureAvailabilityInterface::class)) {
            return !$container->get(FeatureAvailabilityInterface::class)->isFeatureActive($pluginId);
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
