<?php

declare(strict_types=1);

namespace App\View\Theme;

class StyleLoader
{
    private const ALL_SCOPE_DEFAULT_STYLES = [
        'theme_core',
        'theme_critical',
        'theme_tokens',
        'theme_auth_css',
        'admin_tailwind',
        'tailwind_cdn',
        'admin_css',
        'admin_search_css',
        'admin_roles_css',
        'admin_table_bulk_css',
        'fontawesome',
        'sweetalert2',
        'outfit',
        'inter',
    ];

    private const ALL_SCOPE_DEFAULT_SCRIPTS = [
        'sweetalert2_js',
        'htmx',
        'theme_app_js',
        'theme_header_js',
        'theme_mobile_bar_js',
        'theme_customizer_js',
        'admin_theme_bootstrap_js',
        'tailwind_cdn',
        'theme_auth_js',
    ];

    private static ?StyleLoader $instance = null;

    private array $registry = [
        'fontawesome' => [
            'type' => 'css',
            'src' => 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css',
            'attributes' => ['crossorigin' => 'anonymous', 'referrerpolicy' => 'no-referrer'],
        ],
        'sweetalert2' => [
            'type' => 'css',
            'src' => 'https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css',
            'attributes' => [],
        ],
        'sweetalert2_js' => [
            'type' => 'js',
            'src' => 'https://cdn.jsdelivr.net/npm/sweetalert2@11',
            'attributes' => ['defer' => 'defer'],
            'in_footer' => false,
        ],
        'outfit' => [
            'type' => 'css',
            'src' => 'https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap',
            'attributes' => [],
        ],
        'inter' => [
            'type' => 'css',
            'src' => 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap',
            'attributes' => [],
        ],
        'theme_fonts' => [
            'type' => 'css',
            'src' => 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@500;600;700;800;900&display=swap',
            'attributes' => [],
        ],
        'roboto' => [
            'type' => 'css',
            'src' => 'https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap',
            'attributes' => [],
        ],
        'fira_code' => [
            'type' => 'css',
            'src' => 'https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;500;600;700&display=swap',
            'attributes' => [],
        ],
        'jetbrains_mono' => [
            'type' => 'css',
            'src' => 'https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;700&display=swap',
            'attributes' => [],
        ],
        'admin_tailwind' => [
            'type' => 'css',
            'src' => 'asset:css/tailwind.css',
            'attributes' => [],
        ],
        'tailwind_cdn' => [
            'type' => 'js',
            'src' => 'https://cdn.tailwindcss.com',
            'attributes' => [],
            'in_footer' => false,
        ],
        'htmx' => [
            'type' => 'js',
            'src' => 'https://cdn.jsdelivr.net/npm/htmx.org@2.0.4/dist/htmx.min.js',
            'attributes' => ['defer' => 'defer'],
            'in_footer' => false,
        ],
        'theme_core' => [
            'type' => 'css',
            'src' => 'theme_asset:css/style.css',
            'attributes' => [],
        ],
        'theme_app_js' => [
            'type' => 'js',
            'src' => 'theme_asset:js/core/app.js',
            'attributes' => ['type' => 'module'],
            'in_footer' => true,
        ],
        'theme_postbit_js' => [
            'type' => 'js',
            'src' => 'theme_asset:js/postbit.js',
            'attributes' => ['defer' => 'defer'],
            'in_footer' => true,
        ],
        'theme_mobile_bar_js' => [
            'type' => 'js',
            'src' => 'theme_asset:js/mobile-bottom-bar.js',
            'attributes' => ['defer' => 'defer'],
            'in_footer' => true,
        ],
        'theme_code_highlight_js' => [
            'type' => 'js',
            'src' => 'theme_asset:js/code-highlight.js',
            'attributes' => ['defer' => 'defer'],
            'in_footer' => true,
        ],
        'theme_header_js' => [
            'type' => 'js',
            'src' => 'theme_asset:js/header.js',
            'attributes' => ['type' => 'module'],
            'in_footer' => true,
        ],
        'theme_leaderboard_js' => [
            'type' => 'js',
            'src' => 'theme_asset:js/leaderboard.js',
            'attributes' => ['type' => 'module'],
            'in_footer' => true,
        ],
        'admin_css' => [
            'type' => 'css',
            'src' => 'asset:css/admin.css',
            'attributes' => [],
        ],
        'admin_search_css' => [
            'type' => 'css',
            'src' => 'asset:css/admin-search.css',
            'attributes' => [],
        ],
        'admin_roles_css' => [
            'type' => 'css',
            'src' => 'asset:css/admin-roles.css',
            'attributes' => [],
        ],
        'admin_table_bulk_css' => [
            'type' => 'css',
            'src' => 'asset:css/table-bulk.css',
            'attributes' => [],
        ],
        'admin_theme_bootstrap_js' => [
            'type' => 'js',
            'src' => 'asset:js/admin-theme-bootstrap.js',
            'attributes' => [],
            'in_footer' => false,
        ],
        'theme_critical' => [
            'type' => 'css',
            'src' => 'theme_asset:css/critical.css',
            'attributes' => [],
        ],
        'theme_customizer_js' => [
            'type' => 'js',
            'src' => 'asset:js/theme-customizer.js',
            'attributes' => [],
            'in_footer' => false,
        ],
        'moderation_js' => [
            'type' => 'js',
            'src' => 'asset:js/moderation.js',
            'attributes' => ['defer' => 'defer'],
            'in_footer' => true,
        ],
        'theme_tokens' => [
            'type' => 'css',
            'src' => 'theme_asset:css/tokens.css',
            'attributes' => [],
        ],
        'theme_auth_css' => [
            'type' => 'css',
            'src' => 'theme_asset:css/auth.css',
            'attributes' => [],
        ],
        'theme_auth_js' => [
            'type' => 'js',
            'src' => 'theme_asset:js/auth.js',
            'attributes' => ['type' => 'module'],
            'in_footer' => true,
        ],
        'debug_toolbar_css' => [
            'type' => 'css',
            'src' => 'theme_asset:css/debug-toolbar.css',
            'attributes' => [],
        ],
        'debug_toolbar_js' => [
            'type' => 'js',
            'src' => 'theme_asset:js/debug-toolbar.js',
            'attributes' => ['type' => 'module'],
            'in_footer' => true,
        ],
    ];

    private array $enqueuedStyles = [];
    private array $enqueuedScripts = [];
    private array $renderedUrls = [];
    private bool $preconnectsRendered = false;

    private string $scope = 'admin';

    public function __construct()
    {
        $this->loadDefaults();
    }

    public function setScope(string $scope): self
    {
        $this->scope = $scope;
        if ($this->scope !== 'admin') {
            unset(
                $this->enqueuedStyles['admin_tailwind'],
                $this->enqueuedStyles['tailwind_cdn'],
                $this->enqueuedStyles['admin_css'],
                $this->enqueuedStyles['admin_search_css'],
                $this->enqueuedStyles['admin_roles_css'],
                $this->enqueuedStyles['admin_table_bulk_css'],
                $this->enqueuedScripts['tailwind_cdn'],
                $this->enqueuedScripts['admin_theme_bootstrap_js']
            );
        }
        if ($this->scope === 'auth') {
            unset(
                $this->enqueuedStyles['theme_core'],
                $this->enqueuedScripts['htmx'],
                $this->enqueuedScripts['theme_app_js'],
                $this->enqueuedScripts['theme_header_js'],
                $this->enqueuedScripts['theme_mobile_bar_js'],
                $this->enqueuedScripts['theme_customizer_js']
            );
        }
        return $this;
    }

    public function getScope(): string
    {
        return $this->scope;
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function register(string $handle, string $src, string $type = 'css', array $attributes = [], bool $inFooter = true): self
    {
        $this->registry[$handle] = [
            'type' => $type,
            'src' => $src,
            'attributes' => $attributes,
            'in_footer' => $inFooter,
        ];
        return $this;
    }

    public function load(?array $handles = null): self
    {
        if ($handles === null || empty($handles)) {
            $this->loadDefaults();
            return $this;
        }

        foreach ($handles as $handle) {
            $this->enqueue((string)$handle);
        }

        return $this;
    }

    public function loadDefaults(?string $scope = null): self
    {
        if ($scope !== null) {
            $this->setScope($scope);
        }

        foreach (self::ALL_SCOPE_DEFAULT_STYLES as $defaultStyle) {
            unset($this->enqueuedStyles[$defaultStyle]);
        }
        foreach (self::ALL_SCOPE_DEFAULT_SCRIPTS as $defaultScript) {
            unset($this->enqueuedScripts[$defaultScript]);
        }

        if ($this->scope === 'auth') {
            $defaultStyles = ['theme_tokens', 'theme_critical', 'fontawesome', 'sweetalert2', 'outfit', 'inter', 'theme_auth_css'];
            $defaultScripts = ['sweetalert2_js', 'theme_auth_js'];
            foreach ($defaultStyles as $handle) {
                $this->enqueue($handle);
            }
            foreach ($defaultScripts as $handle) {
                $this->enqueue($handle);
            }
            return $this;
        }

        $isDebug = false;
        if (isset($_ENV['APP_DEBUG'])) {
            $isDebug = filter_var($_ENV['APP_DEBUG'], FILTER_VALIDATE_BOOLEAN);
        } elseif (class_exists(\App\Core\Config::class)) {
            $isDebug = (bool)\App\Core\Config::get('app.debug', false);
        }
        $defaultStyles = ['theme_core', 'fontawesome', 'sweetalert2', 'outfit'];
        $defaultScripts = ['sweetalert2_js', 'htmx', 'theme_app_js', 'theme_header_js', 'theme_mobile_bar_js'];

        if ($this->scope === 'admin') {
            if ($isDebug) {
                $this->enqueue('tailwind_cdn');
            } else {
                $defaultStyles[] = 'admin_tailwind';
            }
            $defaultStyles[] = 'admin_css';
            $defaultStyles[] = 'admin_search_css';
            $defaultScripts[] = 'admin_theme_bootstrap_js';
        } else {
            $defaultStyles[] = 'theme_critical';
            $defaultScripts[] = 'theme_customizer_js';
        }

        foreach ($defaultStyles as $handle) {
            $this->enqueue($handle);
        }

        foreach ($defaultScripts as $handle) {
            $this->enqueue($handle);
        }

        return $this;
    }

    public function loadFont(string $fontHandle): self
    {
        foreach (['outfit', 'inter', 'roboto', 'theme_fonts', 'fira_code', 'jetbrains_mono'] as $handle) {
            $this->dequeue($handle);
        }

        $normalized = strtolower(trim($fontHandle));
        if (isset($this->registry[$normalized])) {
            $this->enqueue($normalized);
        } else {
            $this->enqueue('outfit');
        }

        return $this;
    }

    public function loadFonts(array $fontHandles): self
    {
        foreach ($fontHandles as $handle) {
            $this->enqueueFont((string)$handle);
        }
        return $this;
    }

    public function enqueueFont(string $fontHandle): self
    {
        $normalized = strtolower(trim($fontHandle));
        if (isset($this->registry[$normalized])) {
            $this->enqueue($normalized);
        }
        return $this;
    }

    public function enqueueFontAwesome(): self
    {
        return $this->enqueue('fontawesome');
    }

    public function enqueuePostbit(): self
    {
        return $this->enqueue('theme_postbit_js');
    }

    public function enqueueCodeHighlight(): self
    {
        return $this->enqueue('theme_code_highlight_js');
    }

    public function enqueueLeaderboard(): self
    {
        return $this->enqueue('theme_leaderboard_js');
    }

    public function enqueueHeader(): self
    {
        return $this->enqueue('theme_header_js');
    }

    public function enqueueModeration(): self
    {
        return $this->enqueue('moderation_js');
    }

    public function enqueueAuth(): self
    {
        return $this->enqueue('theme_auth_css')
            ->enqueue('theme_auth_js');
    }

    public function enqueueDebugToolbar(): self
    {
        return $this->enqueue('debug_toolbar_css')
            ->enqueue('debug_toolbar_js');
    }

    public function registerGoogleFont(string $handle, string $family, string $weights = '400;500;600;700'): self
    {
        $encodedFamily = rawurlencode($family);
        $src = "https://fonts.googleapis.com/css2?family={$encodedFamily}:wght@{$weights}&display=swap";
        return $this->register($handle, $src, 'css');
    }

    public function hasStyle(string $handle): bool
    {
        return isset($this->enqueuedStyles[$handle]);
    }

    public function hasScript(string $handle): bool
    {
        return isset($this->enqueuedScripts[$handle]);
    }

    public function enqueue(string $handle): self
    {
        $isDebug = false;
        if (isset($_ENV['APP_DEBUG'])) {
            $isDebug = filter_var($_ENV['APP_DEBUG'], FILTER_VALIDATE_BOOLEAN);
        } elseif (class_exists(\App\Core\Config::class)) {
            $isDebug = (bool)\App\Core\Config::get('app.debug', false);
        }

        if (($this->scope === 'forum' || $this->scope === 'auth') && ($handle === 'admin_tailwind' || $handle === 'tailwind_cdn')) {
            return $this;
        }

        if ($isDebug && $handle === 'admin_tailwind') {
            return $this;
        }

        if (!$isDebug && $handle === 'tailwind_cdn') {
            return $this;
        }

        if (!isset($this->registry[$handle])) {
            return $this;
        }

        $asset = $this->registry[$handle];
        if ($asset['type'] === 'css') {
            $this->enqueuedStyles[$handle] = $asset;
        } else {
            $this->enqueuedScripts[$handle] = $asset;
        }

        return $this;
    }

    public function dequeue(string $handle): self
    {
        unset($this->enqueuedStyles[$handle], $this->enqueuedScripts[$handle]);
        return $this;
    }

    public function renderStyles(): string
    {
        if (empty($this->enqueuedStyles)) {
            $this->loadDefaults();
        }

        $html = '';
        $hasGoogleFont = false;
        $hasCdnjs = false;

        foreach ($this->enqueuedStyles as $asset) {
            $src = (string)($asset['src'] ?? '');
            if (str_contains($src, 'fonts.googleapis.com')) {
                $hasGoogleFont = true;
            }
            if (str_contains($src, 'cdnjs.cloudflare.com')) {
                $hasCdnjs = true;
            }
        }

        if ($hasGoogleFont && !$this->preconnectsRendered) {
            $html .= "<link rel=\"preconnect\" href=\"https://fonts.googleapis.com\">\n";
            $html .= "<link rel=\"preconnect\" href=\"https://fonts.gstatic.com\" crossorigin>\n";
        }

        if ($hasCdnjs && !$this->preconnectsRendered) {
            $html .= "<link rel=\"preconnect\" href=\"https://cdnjs.cloudflare.com\">\n";
        }

        if ($hasGoogleFont || $hasCdnjs) {
            $this->preconnectsRendered = true;
        }

        foreach ($this->enqueuedStyles as $handle => $asset) {
            if ($this->scope !== 'admin' && ($handle === 'admin_tailwind' || $handle === 'tailwind_cdn')) {
                continue;
            }
            $url = $this->resolveSrc((string)$asset['src']);
            if (isset($this->renderedUrls[$url])) {
                continue;
            }
            $this->renderedUrls[$url] = true;
            $attrStr = $this->renderAttributes((array)($asset['attributes'] ?? []));
            $safeHandle = htmlspecialchars($handle, ENT_QUOTES, 'UTF-8');
            $html .= "<link rel=\"stylesheet\" id=\"style-{$safeHandle}\" href=\"{$url}\"{$attrStr}>\n";
        }

        return $html;
    }

    public function renderScripts(bool $footer = true): string
    {
        if (empty($this->enqueuedScripts) && empty($this->enqueuedStyles)) {
            $this->loadDefaults();
        }

        $html = '';
        foreach ($this->enqueuedScripts as $handle => $asset) {
            if ($this->scope !== 'admin' && ($handle === 'admin_tailwind' || $handle === 'tailwind_cdn')) {
                continue;
            }
            $inFooter = (bool)($asset['in_footer'] ?? true);
            if ($inFooter === $footer) {
                $url = $this->resolveSrc((string)$asset['src']);
                if (isset($this->renderedUrls[$url])) {
                    continue;
                }
                $this->renderedUrls[$url] = true;
                $attrStr = $this->renderAttributes((array)($asset['attributes'] ?? []));
                $safeHandle = htmlspecialchars($handle, ENT_QUOTES, 'UTF-8');
                $html .= "<script id=\"script-{$safeHandle}\" src=\"{$url}\"{$attrStr}></script>\n";
            }
        }

        return $html;
    }

    public function clear(): void
    {
        $this->scope = 'admin';
        $this->enqueuedStyles = [];
        $this->enqueuedScripts = [];
        $this->renderedUrls = [];
        $this->preconnectsRendered = false;
    }

    public function getRegistry(): array
    {
        return $this->registry;
    }

    private function resolveSrc(string $src): string
    {
        if (str_starts_with($src, 'asset:')) {
            return htmlspecialchars(asset(substr($src, 6)), ENT_QUOTES, 'UTF-8');
        }

        if (str_starts_with($src, 'theme_asset:')) {
            $path = substr($src, 12);
            if (function_exists('theme_asset')) {
                return htmlspecialchars(theme_asset($path, 'default'), ENT_QUOTES, 'UTF-8');
            }
            return htmlspecialchars('/themes/default/' . $path, ENT_QUOTES, 'UTF-8');
        }

        return htmlspecialchars($src, ENT_QUOTES, 'UTF-8');
    }

    private function renderAttributes(array $attributes): string
    {
        if (empty($attributes)) {
            return '';
        }

        $html = '';
        foreach ($attributes as $key => $val) {
            $safeKey = htmlspecialchars((string)$key, ENT_QUOTES, 'UTF-8');
            $safeVal = htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
            $html .= " {$safeKey}=\"{$safeVal}\"";
        }

        return $html;
    }
}
