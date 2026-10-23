<?php

declare(strict_types=1);

use App\Core\Container;
use App\I18n\Translator;

\App\Core\FileLoader::requireOnce('helpers.view_components');

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        static $manifest = null;
        $manifest ??= new \App\View\AssetManifest();
        return $manifest->url($path);
    }
}

if (!function_exists('asset_integrity')) {
    function asset_integrity(string $path): string
    {
        static $manifest = null;
        $manifest ??= new \App\View\AssetManifest();
        return $manifest->integrity($path);
    }
}

if (!function_exists('theme_asset')) {
    function theme_asset(string $path, ?string $theme = null): string
    {
        static $fallbackThemeManager = null;
        $container = Container::getInstance();
        $themeManager = $container !== null && $container->has(\App\View\ThemeManager::class)
            ? $container->get(\App\View\ThemeManager::class)
            : ($fallbackThemeManager ??= new \App\View\ThemeManager());
        $cleanPath = ltrim($path, '/');
        $assetPath = str_starts_with($cleanPath, 'assets/') ? $cleanPath : "assets/{$cleanPath}";
        $activeTheme = $themeManager->getActiveTheme();
        $requestedTheme = $theme ?? $activeTheme;
        if ($requestedTheme !== $activeTheme) {
            $themeManager->setActiveTheme($requestedTheme);
        }
        $resolved = $themeManager->themeAsset($assetPath);
        if ($requestedTheme !== $activeTheme) {
            $themeManager->setActiveTheme($activeTheme);
        }
        return site_url(ltrim($resolved, '/'));
    }
}

if (!function_exists('theme_asset_integrity')) {
    function theme_asset_integrity(string $path, ?string $theme = null): string
    {
        static $fallbackThemeManager = null;
        $container = Container::getInstance();
        $themeManager = $container !== null && $container->has(\App\View\ThemeManager::class)
            ? $container->get(\App\View\ThemeManager::class)
            : ($fallbackThemeManager ??= new \App\View\ThemeManager());
        $cleanPath = ltrim($path, '/');
        $assetPath = str_starts_with($cleanPath, 'assets/') ? $cleanPath : "assets/{$cleanPath}";
        $activeTheme = $themeManager->getActiveTheme();
        $requestedTheme = $theme ?? $activeTheme;
        if ($requestedTheme !== $activeTheme) {
            $themeManager->setActiveTheme($requestedTheme);
        }
        $integrity = $themeManager->themeAssetIntegrity($assetPath);
        if ($requestedTheme !== $activeTheme) {
            $themeManager->setActiveTheme($activeTheme);
        }
        return $integrity;
    }
}

if (!function_exists('render_partial')) {
    function render_partial(string $name, array $data = []): string
    {
        $container = Container::getInstance();
        $engine = $container !== null && $container->has(\App\View\TemplateEngine::class)
            ? $container->get(\App\View\TemplateEngine::class)
            : null;
        $themeManager = $engine?->getThemeManager() ?? ($container !== null && $container->has(\App\View\ThemeManager::class)
            ? $container->get(\App\View\ThemeManager::class)
            : new \App\View\ThemeManager());
        $activeEngine = ($data['templateEngine'] ?? null) instanceof \App\View\TemplateEngine
            ? $data['templateEngine']
            : ($engine ?? new \App\View\TemplateEngine($themeManager));
        if (str_contains($name, '::')) {
            return $activeEngine->render($name, $data, null);
        }
        $cleanName = preg_replace('/\.(php|twig)$/', '', ltrim($name, '/')) ?? ltrim($name, '/');
        $candidates = str_starts_with($cleanName, 'partials/') ? [$cleanName, substr($cleanName, 9)] : ["partials/{$cleanName}", $cleanName];
        $selectedCandidate = $candidates[0];
        $resolved = $themeManager->resolveTemplate($selectedCandidate);
        foreach ($candidates as $candidate) {
            $path = $themeManager->resolveTemplate($candidate);
            if (is_file($path)) {
                [$selectedCandidate, $resolved] = [$candidate, $path];
                break;
            }
        }
        if (str_ends_with($resolved, '.twig') && is_file($resolved)) {
            return $activeEngine->render($selectedCandidate, $data, null);
        }
        return \App\Core\FileLoader::capture($resolved, $data);
    }
}

if (!function_exists('load_partial')) {
    function load_partial(string $name, array $data = []): void
    {
        echo render_partial($name, $data);
    }
}

if (!function_exists('theme_partial')) {
    function theme_partial(string $name, array $data = []): void
    {
        load_partial($name, $data);
    }
}

if (!function_exists('render_component')) {
    function render_component(string $name, array $props = [], array $slots = []): string
    {
        static $coreMap = [
            'alert' => \App\View\Components\AlertComponent::class, 'card' => \App\View\Components\CardComponent::class,
            'hero' => \App\View\Components\HeroComponent::class, 'header' => \App\View\Components\Forum\HeaderComponent::class,
            'footer' => \App\View\Components\Forum\FooterComponent::class, 'breadcrumb' => \App\View\Components\Forum\BreadcrumbComponent::class,
            'category-header' => \App\View\Components\Forum\CategoryHeaderComponent::class, 'category-list' => \App\View\Components\Forum\CategoryListComponent::class,
            'thread-header' => \App\View\Components\Forum\ThreadHeaderComponent::class, 'thread-list' => \App\View\Components\Forum\ThreadListComponent::class,
            'thread-sidebar' => \App\View\Components\Forum\ThreadSidebarComponent::class, 'last-topics' => \App\View\Components\Forum\LastTopicsComponent::class,
            'pinned-threads' => \App\View\Components\Forum\PinnedThreadsComponent::class, 'post-list' => \App\View\Components\Forum\PostListComponent::class,
            'reply-editor' => \App\View\Components\Forum\ReplyEditorComponent::class, 'rich-editor' => \App\View\Components\Forum\RichEditorComponent::class,
            'forum-stats' => \App\View\Components\Forum\ForumStatsComponent::class, 'forum-sidebar' => \App\View\Components\Forum\ForumSidebarComponent::class,
            'announcement' => \App\View\Components\Forum\AnnouncementComponent::class, 'active-members' => \App\View\Components\Forum\ActiveMembersComponent::class,
            'search-box' => \App\View\Components\Forum\SearchBoxComponent::class, 'poll-widget' => \App\View\Components\Forum\PollWidgetComponent::class,
            'leaderboard' => \App\View\Components\Forum\LeaderboardComponent::class,
            'workspace-split' => \App\View\Components\Forum\WorkspaceSplitComponent::class,
            'bento-strip' => \App\View\Components\Forum\BentoStripComponent::class,
            'workspace-portal' => \App\View\Components\Forum\WorkspacePortalComponent::class,
        ];
        $registry = \App\View\Components\ComponentRegistry::getInstance();
        $normalized = $registry->has($name) ? $name : str_replace('_', '-', $name);
        if (!$registry->has($normalized) && isset($coreMap[$normalized])) {
            $class = $coreMap[$normalized];
            $component = new $class();
            if ($component instanceof \App\View\Components\ComponentInterface) {
                $registry->register($component);
            }
        }
        return $registry->render($normalized, $props, $slots);
    }
}

if (!function_exists('load_component')) {
    function load_component(string $name, array $props = [], array $slots = []): void
    {
        echo render_component($name, $props, $slots);
    }
}

if (!function_exists('load_content')) {
    function load_content(?string $default = null): void
    {
        echo \App\View\LayoutContext::get($default ?? '');
    }
}

if (!function_exists('render_content')) {
    function render_content(?string $default = null): string
    {
        return \App\View\LayoutContext::get($default ?? '');
    }
}

if (!function_exists('layout_content')) {
    function layout_content(?string $default = null): string
    {
        return \App\View\LayoutContext::get($default ?? '');
    }
}

if (!function_exists('has_content')) {
    function has_content(): bool
    {
        return \App\View\LayoutContext::has();
    }
}

if (!function_exists('start_section')) {
    function start_section(string $name): void
    {
        \App\View\LayoutContext::startSection($name);
    }
}

if (!function_exists('end_section')) {
    function end_section(): void
    {
        \App\View\LayoutContext::endSection();
    }
}

if (!function_exists('render_section')) {
    function render_section(string $name, ?string $default = null): string
    {
        return \App\View\LayoutContext::getSection($name, $default ?? '');
    }
}

if (!function_exists('load_section')) {
    function load_section(string $name, ?string $default = null): void
    {
        echo \App\View\LayoutContext::getSection($name, $default ?? '');
    }
}

if (!function_exists('has_section')) {
    function has_section(string $name): bool
    {
        return \App\View\LayoutContext::hasSection($name);
    }
}

if (!function_exists('extend_layout')) {
    function extend_layout(string $layout, array $data = [], ?string $content = null): void
    {
        $container = Container::getInstance();
        $engine = $container !== null && $container->has(\App\View\TemplateEngine::class)
            ? $container->get(\App\View\TemplateEngine::class)
            : null;
        $themeManager = $engine?->getThemeManager() ?? ($container !== null && $container->has(\App\View\ThemeManager::class)
            ? $container->get(\App\View\ThemeManager::class)
            : new \App\View\ThemeManager());
        $cleanName = ltrim($layout, '/');
        if (!str_starts_with($cleanName, 'layouts/')) {
            $cleanName = "layouts/{$cleanName}";
        }
        $layoutPath = $themeManager->resolveTemplate($cleanName);
        if ($content !== null) {
            $data['content'] = $content;
            \App\View\LayoutContext::push($content);
        }
        try {
            if (str_ends_with($layoutPath, '.twig') && is_file($layoutPath)) {
                $activeEngine = $engine ?? new \App\View\TemplateEngine($themeManager);
                echo $activeEngine->render($cleanName, $data, null);
                return;
            }
            \App\Core\FileLoader::include($layoutPath, $data);
        } finally {
            if ($content !== null) {
                \App\View\LayoutContext::pop();
            }
        }
    }
}

if (!function_exists('header_config')) {
    function header_config(?string $key = null, mixed $default = null): mixed
    {
        $instance = \App\View\Theme\HeaderConfig::getInstance();
        if ($key === null) {
            return $instance;
        }
        return $instance->get($key, $default);
    }
}

if (!function_exists('footer_config')) {
    function footer_config(): \App\View\Theme\FooterConfig
    {
        return \App\View\Theme\FooterConfig::getInstance();
    }
}

if (!function_exists('svg_icon')) {
    function svg_icon(string $name, string $class = '', array $attributes = []): string
    {
        return \App\View\Icons\SvgSpriteRegistry::getInstance()->render($name, $class, $attributes);
    }
}

if (!function_exists('svg_sprite')) {
    function svg_sprite(): string
    {
        return \App\View\Icons\SvgSpriteRegistry::getInstance()->renderSprite();
    }
}
