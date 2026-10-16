<?php

declare(strict_types=1);

if (!function_exists('render_stat_card')) {
    function render_stat_card(
        string $title,
        string|int $value,
        string $icon,
        string $trend,
        string $trendType = 'up',
        string $valueColorClass = 'text-white'
    ): string {
        $trendIcon = match ($trendType) {
            'down' => 'fa-arrow-trend-down',
            'warning' => 'fa-triangle-exclamation',
            'neutral' => 'fa-circle-info',
            'danger' => 'fa-circle-xmark',
            default => 'fa-arrow-trend-up',
        };

        $trendColor = match ($trendType) {
            'down', 'danger' => 'text-rose-400',
            'warning' => 'text-amber-400',
            'neutral' => 'text-slate-400',
            default => 'text-emerald-400',
        };

        return "<div class='stat-card'>
            <div class='stat-card__body'>
                <p class='stat-card__title'>" . sanitize($title) . "</p>
                <h2 class='stat-card__value {$valueColorClass}'>" . sanitize((string)$value) . "</h2>
                <p class='stat-card__trend stat-card__trend--{$trendType}'>
                    <i class='fa-solid {$trendIcon}'></i> " . sanitize($trend) . "
                </p>
            </div>
            <div class='stat-card__icon-box'>
                <i class='{$icon}'></i>
            </div>
        </div>";
    }
}

if (!function_exists('renderStatCard')) {
    function renderStatCard(
        string $title,
        string|int $value,
        string $icon,
        string $trend,
        string $trendType = 'up',
        string $valueColorClass = 'text-white'
    ): string {
        return render_stat_card($title, $value, $icon, $trend, $trendType, $valueColorClass);
    }
}

if (!function_exists('render_status_card')) {
    function render_status_card(array $props = [], ?bool $minimal = null): string
    {
        if ($minimal !== null) {
            $props['minimal'] = $minimal;
        }
        $container = \App\Core\Container::getInstance();
        $engine = $container !== null && $container->has(\App\View\TemplateEngine::class)
            ? $container->get(\App\View\TemplateEngine::class)
            : null;
        $themeManager = $engine?->getThemeManager() ?? ($container !== null && $container->has(\App\View\ThemeManager::class)
            ? $container->get(\App\View\ThemeManager::class)
            : null);
        if ($themeManager !== null) {
            $resolved = $themeManager->resolveTemplate('components/alert');
            if (str_ends_with($resolved, '.twig') && is_file($resolved)) {
                $activeEngine = $engine ?? new \App\View\TemplateEngine($themeManager);
                return $activeEngine->render('components/alert', array_merge($props, ['props' => $props, 'slots' => []]), null);
            }
        }
        static $alertComp = null;
        if ($alertComp === null) {
            $alertComp = new \App\View\Components\AlertComponent();
        }
        return $alertComp->render($props);
    }
}

if (!function_exists('renderStatusCard')) {
    function renderStatusCard(array $props = [], ?bool $minimal = null): string
    {
        return render_status_card($props, $minimal);
    }
}

if (!function_exists('render_empty_state')) {
    function render_empty_state(array $props = []): string
    {
        return render_status_card($props);
    }
}

if (!function_exists('social_links')) {
    function social_links(): array
    {
        if (class_exists(\App\Plugins\SocialMediaPlugin\SocialMediaPlugin::class) && !\App\Plugins\SocialMediaPlugin\SocialMediaPlugin::isAttached()) {
            return [];
        }

        if (function_exists('extension_active')) {
            $container = \App\Core\Container::getInstance();
            $hasRuntime = $container !== null && (
                $container->has(\Framework\Contracts\Extension\ExtensionFeatureAvailabilityInterface::class)
                || $container->has(\Framework\Contracts\Extension\ExtensionRuntimeInterface::class)
                || $container->has(\Framework\Contracts\Extension\CompiledRuntimeSnapshot::class)
            );
            if ($hasRuntime && !extension_active('social_media')) {
                return [];
            }
        }

        $settingsManager = (function_exists('app') && app()->has(\App\Settings\SettingsSchemaManager::class))
            ? app(\App\Settings\SettingsSchemaManager::class)
            : new \App\Settings\SettingsSchemaManager();
        $raw = $settingsManager->getSetting('social_links_data', '');
        $links = [];
        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $links = $decoded;
            }
        }
        if (empty($links)) {
            $githubUrl = (string)$settingsManager->getSetting('social_github', '');
            $twitterUrl = (string)$settingsManager->getSetting('social_twitter', '');
            $linkedinUrl = (string)$settingsManager->getSetting('social_linkedin', '');
            if ($githubUrl !== '') {
                $links[] = ['id' => 'soc_github', 'platform' => 'github', 'url' => $githubUrl, 'sort_order' => 1];
            }
            if ($twitterUrl !== '') {
                $links[] = ['id' => 'soc_twitter', 'platform' => 'x', 'url' => $twitterUrl, 'sort_order' => 2];
            }
            if ($linkedinUrl !== '') {
                $links[] = ['id' => 'soc_linkedin', 'platform' => 'linkedin', 'url' => $linkedinUrl, 'sort_order' => 3];
            }
        }
        usort($links, static fn (array $a, array $b): int => ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0));
        $result = [];
        foreach ($links as $item) {
            $platformKey = strtolower((string)($item['platform'] ?? 'website'));
            $platformEnum = \App\Domain\Enums\SocialPlatform::tryFrom($platformKey) ?? \App\Domain\Enums\SocialPlatform::Website;
            $url = trim((string)($item['url'] ?? ''));
            $isActive = array_key_exists('is_active', $item) ? !empty($item['is_active']) : true;
            if ($url !== '' && $isActive) {
                $result[] = [
                    'id' => (string)($item['id'] ?? ''),
                    'platform' => $platformEnum->value,
                    'label' => $platformEnum->label(),
                    'icon' => $platformEnum->iconClass(),
                    'color' => $platformEnum->color(),
                    'url' => $url,
                    'sort_order' => (int)($item['sort_order'] ?? 0),
                    'is_active' => true,
                ];
            }
        }
        return $result;
    }
}

if (!function_exists('render_social_links')) {
    function render_social_links(string $variant = 'footer'): string
    {
        return \App\Plugins\SocialMediaPlugin\SocialMediaPlugin::render($variant);
    }
}

if (!function_exists('normalize_fa_icon')) {
    function normalize_fa_icon(?string $icon, string $default = 'fa-folder'): string
    {
        $icon = trim((string)($icon ?? ''));
        if ($icon === '') {
            $icon = $default;
        }
        $icon = (string)preg_replace('/\bfa-fa-/', 'fa-', $icon);
        if (preg_match('/^fa-(solid|regular|brands|light|thin|duotone)\s+/i', $icon)) {
            return $icon;
        }
        if (str_starts_with($icon, 'fa-')) {
            return 'fa-solid ' . $icon;
        }
        if (preg_match('/^[a-z0-9-]+$/i', $icon)) {
            return 'fa-solid fa-' . $icon;
        }
        return $icon;
    }
}

if (!function_exists('is_fa_icon')) {
    function is_fa_icon(?string $icon): bool
    {
        $icon = trim((string)($icon ?? ''));
        if ($icon === '') {
            return true;
        }
        return str_starts_with($icon, 'fa-') || preg_match('/^[a-z0-9-]+$/i', $icon) === 1;
    }
}

if (!function_exists('render_admin_field')) {
    function render_admin_field(string $type, string $name, array $options = []): string
    {
        return \App\Form\FormFieldRenderer::renderStandalone($type, $name, $options);
    }
}

if (!function_exists('admin_field')) {
    function admin_field(string $type, string $name, array $options = []): string
    {
        return render_admin_field($type, $name, $options);
    }
}

if (!function_exists('render_blog_cover_placeholder')) {
    function render_blog_cover_placeholder(int|string $id = 0, string $title = '', string $size = 'normal'): string
    {
        $rawId = (string)$id;
        $cleanId = preg_replace('/[^a-zA-Z0-9_-]/', '', $rawId);
        if ($cleanId === '') {
            $cleanId = substr(md5($title !== '' ? $title : (string)microtime(true)), 0, 8);
        }
        $sizeClass = $size === 'large' ? ' blog-cover-placeholder--large' : '';
        $gradId = 'bcp-grad-' . $cleanId;
        $patId = 'bcp-pat-' . $cleanId;

        return '<div class="blog-cover-placeholder' . $sizeClass . '" aria-hidden="true" data-placeholder-id="' . $cleanId . '">'
            . '<svg class="blog-cover-placeholder__svg" viewBox="0 0 800 450" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">'
            . '<defs>'
            . '<linearGradient id="' . $gradId . '" x1="0%" y1="0%" x2="100%" y2="100%">'
            . '<stop offset="0%" stop-color="#1C2330" />'
            . '<stop offset="50%" stop-color="#151A23" />'
            . '<stop offset="100%" stop-color="#0D1016" />'
            . '</linearGradient>'
            . '<pattern id="' . $patId . '" width="32" height="32" patternUnits="userSpaceOnUse">'
            . '<path d="M 32 0 L 0 32 M 0 0 L 32 32" fill="none" stroke="rgba(255, 255, 255, 0.03)" stroke-width="1" />'
            . '<circle cx="16" cy="16" r="1" fill="rgba(255, 255, 255, 0.05)" />'
            . '</pattern>'
            . '<radialGradient id="' . $gradId . '-glow" cx="80%" cy="20%" r="60%">'
            . '<stop offset="0%" class="blog-cover-placeholder__glow-stop" stop-color="var(--color-primary-glow, color-mix(in srgb, var(--color-primary, #eb1536) 28%, transparent))" />'
            . '<stop offset="100%" stop-color="transparent" />'
            . '</radialGradient>'
            . '</defs>'
            . '<rect width="100%" height="100%" fill="url(#' . $gradId . ')" />'
            . '<rect width="100%" height="100%" fill="url(#' . $gradId . '-glow)" />'
            . '<rect width="100%" height="100%" fill="url(#' . $patId . ')" />'
            . '</svg>'
            . '<div class="blog-cover-placeholder__badge">'
            . '<i class="fa-regular fa-image blog-cover-placeholder__icon" aria-hidden="true"></i>'
            . '</div>'
            . '</div>';
    }
}
