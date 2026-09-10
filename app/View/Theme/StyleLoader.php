<?php

declare(strict_types=1);

namespace App\View\Theme;

class StyleLoader
{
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
            'attributes' => [],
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
    ];

    private array $enqueuedStyles = [];
    private array $enqueuedScripts = [];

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
                $this->enqueuedScripts['tailwind_cdn']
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
        } elseif ($this->scope !== 'admin') {
            unset(
                $this->enqueuedStyles['admin_tailwind'],
                $this->enqueuedStyles['tailwind_cdn'],
                $this->enqueuedScripts['tailwind_cdn']
            );
        }

        $isDebug = false;
        if (isset($_ENV['APP_DEBUG'])) {
            $isDebug = filter_var($_ENV['APP_DEBUG'], FILTER_VALIDATE_BOOLEAN);
        } elseif (class_exists(\App\Core\Config::class)) {
            $isDebug = (bool)\App\Core\Config::get('app.debug', false);
        }
        $defaultStyles = ['theme_core', 'fontawesome', 'sweetalert2', 'outfit'];
        $defaultScripts = ['sweetalert2_js', 'htmx', 'theme_app_js', 'theme_postbit_js'];

        if ($this->scope === 'admin') {
            if ($isDebug) {
                $this->enqueue('tailwind_cdn');
            } else {
                $defaultStyles[] = 'admin_tailwind';
            }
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

        if ($this->scope === 'forum' && ($handle === 'admin_tailwind' || $handle === 'tailwind_cdn')) {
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

        if ($hasGoogleFont) {
            $html .= "<link rel=\"preconnect\" href=\"https://fonts.googleapis.com\">\n";
            $html .= "<link rel=\"preconnect\" href=\"https://fonts.gstatic.com\" crossorigin>\n";
        }

        if ($hasCdnjs) {
            $html .= "<link rel=\"preconnect\" href=\"https://cdnjs.cloudflare.com\">\n";
        }

        foreach ($this->enqueuedStyles as $handle => $asset) {
            if ($this->scope !== 'admin' && ($handle === 'admin_tailwind' || $handle === 'tailwind_cdn')) {
                continue;
            }
            $url = $this->resolveSrc((string)$asset['src']);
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
