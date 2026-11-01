<?php

declare(strict_types=1);

namespace App\View;

final class ViewRenderer
{
    private static array $pathCache = [];
    private static array $existsCache = [];
    private static ?TemplateEngine $fallbackEngine = null;

    public static function resolve(string $filePath): string
    {
        if (isset(self::$pathCache[$filePath])) {
            return self::$pathCache[$filePath];
        }
        $resolved = \App\Core\FileLoader::path($filePath);
        if (self::fileExists($resolved)) {
            self::$pathCache[$filePath] = $resolved;
        }
        return $resolved;
    }

    public static function clearCache(): void
    {
        self::$pathCache = [];
        self::$existsCache = [];
        self::$fallbackEngine = null;
    }

    public static function capture(string $filePath, array $data = []): string
    {
        [$resolvedPath, $templateId, $engine] = self::resolveThemeAware($filePath, $data);
        if (!self::fileExists($resolvedPath)) {
            return '';
        }

        $data = array_merge(TemplateEngine::getShared(), $data);

        $pushed = false;
        if (array_key_exists('content', $data) && is_string($data['content'])) {
            LayoutContext::push($data['content']);
            $pushed = true;
        }

        try {
            if (str_ends_with($resolvedPath, '.twig')) {
                $activeEngine = $engine ?? (self::$fallbackEngine ??= new TemplateEngine());
                if ($templateId !== null) {
                    return $activeEngine->render($templateId, $data, null);
                }
                $data['themeManager'] = $data['themeManager'] ?? $activeEngine->getThemeManager();
                $html = $activeEngine->getTwig()->renderFile(
                    $resolvedPath,
                    $data,
                    $activeEngine->getThemeManager()->getTemplateSearchPaths()
                );
                return TemplateEngine::filterInactivePlugins($html);
            }

            throw new \InvalidArgumentException(__('theme.v5.pure_twig_required'));
        } finally {
            if ($pushed) {
                LayoutContext::pop();
            }
        }
    }

    public static function include(string $filePath, array $data = []): void
    {
        echo self::capture($filePath, $data);
    }

    private static function resolveThemeAware(string $filePath, array $data = []): array
    {
        $resolvedPath = self::resolve($filePath);
        $container = \App\Core\Container::getInstance();
        $engine = $container !== null && $container->has(TemplateEngine::class)
            ? $container->get(TemplateEngine::class)
            : null;
        $dataThemeManager = ($data['themeManager'] ?? null) instanceof ThemeManager ? $data['themeManager'] : null;
        $themeManager = $dataThemeManager ?? $engine?->getThemeManager() ?? ($container !== null && $container->has(ThemeManager::class)
            ? $container->get(ThemeManager::class)
            : null);

        if ($themeManager === null || $themeManager->getActiveTheme() === 'default') {
            return [$resolvedPath, null, $engine];
        }

        $defaultRoot = rtrim(\App\Core\Path::themes('default'), '/\\') . '/';
        $normalizedResolved = str_replace('\\', '/', $resolvedPath);
        $normalizedDefaultRoot = str_replace('\\', '/', $defaultRoot);
        if (!str_starts_with($normalizedResolved, $normalizedDefaultRoot)) {
            return [$resolvedPath, null, $engine];
        }

        $relative = substr($normalizedResolved, strlen($normalizedDefaultRoot));
        if (str_starts_with($relative, 'templates/')) {
            $relative = substr($relative, 10);
        }
        $templateId = preg_replace('/\.(php|twig)$/', '', $relative) ?? $relative;

        $themeResolved = $themeManager->resolveTemplate($templateId);
        if (self::fileExists($themeResolved) && $themeResolved !== $resolvedPath) {
            $activeEngine = ($engine !== null && $engine->getThemeManager()->getActiveTheme() === $themeManager->getActiveTheme())
                ? $engine
                : new TemplateEngine($themeManager);
            return [$themeResolved, $templateId, $activeEngine];
        }

        return [$resolvedPath, null, $engine];
    }

    private static function fileExists(string $path): bool
    {
        if (isset(self::$existsCache[$path])) {
            return true;
        }
        if (is_file($path)) {
            return self::$existsCache[$path] = true;
        }
        return false;
    }
}
