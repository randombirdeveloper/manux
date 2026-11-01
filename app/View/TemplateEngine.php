<?php

declare(strict_types=1);

namespace App\View;

use App\Adapters\Template\TwigTemplateAdapter;
use App\Core\View\ViewResolver;
use App\View\Theme\TemplateRenderPipeline;

class TemplateEngine
{
    private ThemeManager $themeManager;
    private ViewResolver $viewResolver;
    private TwigTemplateAdapter $twig;
    private TemplateRenderPipeline $pipeline;
    private static array $layoutPathCache = [];
    private static array $viewPathCache = [];
    private static array $fileExistsCache = [];
    private int $renderDepth = 0;
    private static array $sharedData = [];
    private static ?TwigTemplateAdapter $sharedTwig = null;

    public static function share(string|array $key, mixed $value = null): void
    {
        if (is_array($key)) {
            self::$sharedData = array_merge(self::$sharedData, $key);
        } else {
            self::$sharedData[$key] = $value;
        }
    }

    public static function getShared(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return self::$sharedData;
        }
        return self::$sharedData[$key] ?? $default;
    }

    public static function clearShared(): void
    {
        self::$sharedData = [];
    }

    public function __construct(
        ?ThemeManager $themeManager = null,
        ?ViewResolver $viewResolver = null,
        ?TwigTemplateAdapter $twig = null,
        private readonly ?\App\Modules\Experience\Application\Service\ThemeDefaultsService $themeDefaultsService = null
    ) {
        $container = \App\Core\Container::getInstance();
        $this->themeManager = $themeManager ?? ($container->hasBindingOrInstance(ThemeManager::class)
            ? $container->get(ThemeManager::class)
            : new ThemeManager());
        $this->viewResolver = $viewResolver ?? ($container->hasBindingOrInstance(ViewResolver::class)
            ? $container->get(ViewResolver::class)
            : new ViewResolver());
        $this->twig = $twig ?? ($container->hasBindingOrInstance(TwigTemplateAdapter::class)
            ? $container->get(TwigTemplateAdapter::class)
            : (self::$sharedTwig ??= new TwigTemplateAdapter(debug: false, sandboxed: true)));
        $this->pipeline = new TemplateRenderPipeline($this->themeManager, $this->themeDefaultsService);
    }

    public function getThemeManager(): ThemeManager
    {
        return $this->themeManager;
    }

    public function getTwig(): TwigTemplateAdapter
    {
        return $this->twig;
    }

    public function getPipeline(): TemplateRenderPipeline
    {
        return $this->pipeline;
    }

    public function render(string $view, array $data = [], ?string $layout = null): string
    {
        $this->renderDepth++;
        try {
            $data = array_merge(self::$sharedData, $data);
            $data['_theme'] = $data['_theme'] ?? $this->pipeline->resolveThemeContextData();

            $registryVersion = class_exists(\App\Core\View\ViewRegistry::class)
                ? \App\Core\View\ViewRegistry::getDefaultInstance()->getVersion()
                : 0;
            $viewCacheKey = $registryVersion
                . ':' . $this->themeManager->getThemesPath()
                . ':' . $this->themeManager->getActiveTheme()
                . ':' . $view;
            if (isset(self::$viewPathCache[$viewCacheKey])) {
                $viewPath = self::$viewPathCache[$viewCacheKey];
            } elseif ($this->viewResolver->isPluginView($view)) {
                $viewPath = self::$viewPathCache[$viewCacheKey] = $this->viewResolver->resolve($view, $this->themeManager);
            } else {
                $viewPath = self::$viewPathCache[$viewCacheKey] = $this->themeManager->resolveTemplate($view);
            }

            if ($view !== 'errors/content-missing' && (str_starts_with($view, 'errors/') || str_starts_with($view, 'admin/errors/'))) {
                $layout = null;
            }

            $data['_has_layout'] = ($layout !== null);
            $data['themeManager'] = $data['themeManager'] ?? $this->themeManager;

            $content = $this->renderPath($viewPath, $data, $view);
            $content = $this->pipeline->processViewContent($view, $content);

            if ($layout !== null) {
                $layoutName = ltrim($layout, '/');
                if (!str_starts_with($layoutName, 'layouts/')) {
                    $layoutName = "layouts/{$layoutName}";
                }

                $layoutChain = $layoutName === 'layouts/profile'
                    ? ['layouts/profile', 'layouts/main']
                    : [$layoutName];

                foreach ($layoutChain as $currentLayout) {
                    $cacheKey = $this->themeManager->getThemesPath() . ':' . $this->themeManager->getActiveTheme() . ':' . $currentLayout;
                    $layoutPath = self::$layoutPathCache[$cacheKey] ??= $this->themeManager->resolveTemplate($currentLayout);
                    if ($this->isFile($layoutPath)) {
                        \App\View\LayoutContext::push($content);
                        try {
                            $content = $this->renderPath($layoutPath, array_merge($data, ['content' => $content]), $currentLayout);
                            $content = $this->pipeline->processLayoutContent($currentLayout, $content);
                        } finally {
                            \App\View\LayoutContext::pop();
                        }
                    }
                }
            }

            if ($this->renderDepth === 1) {
                return $this->pipeline->finalize($content);
            }

            return $content;
        } finally {
            $this->renderDepth--;
        }
    }

    private function renderPath(string $path, array $data, ?string $logicalView = null): string
    {
        if (!$this->isFile($path)) {
            $baseFallback = \App\View\Theme\ThemeIsolationGuard::resolveBaseThemePath($this->themeManager, $path, $logicalView);
            if ($baseFallback !== null && $baseFallback !== $path && $this->isFile($baseFallback)) {
                return $this->renderPath($baseFallback, $data, $logicalView);
            }
            $fallback = $this->themeManager->resolveTemplate('errors/content-missing');
            if ($fallback !== $path && $this->isFile($fallback)) {
                return $this->renderPath($fallback, array_merge($data, ['missingTemplate' => $path]), 'errors/content-missing');
            }
            return '';
        }

        return \App\View\Theme\ThemeIsolationGuard::renderWithFallback(
            $this->themeManager,
            $path,
            $logicalView,
            fn (string $targetPath): string => $this->executeRenderFile($targetPath, $data),
            fn (string $fallbackPath): string => $this->executeRenderFile($fallbackPath, $data)
        );
    }

    private function isFile(string $path): bool
    {
        if (isset(self::$fileExistsCache[$path])) {
            return true;
        }
        if (is_file($path)) {
            return self::$fileExistsCache[$path] = true;
        }
        return false;
    }

    private function executeRenderFile(string $path, array $data): string
    {
        if (str_ends_with($path, '.twig')) {
            return $this->twig->renderFile($path, $data, $this->themeManager->getTemplateSearchPaths());
        }
        throw new \InvalidArgumentException(__('theme.v5.pure_twig_required'));
    }

    public static function filterInactivePlugins(string $html): string
    {
        return TemplateRenderPipeline::filterInactivePlugins($html);
    }
}
