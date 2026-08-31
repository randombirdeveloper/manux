<?php

declare(strict_types=1);

namespace App\View\Theme;

class StyleLoader
{
    private static ?StyleLoader $instance = null;

    private array $registry = [
        'fontawesome' => [
            'type' => 'css',
            'src' => 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css',
            'attributes' => ['crossorigin' => 'anonymous'],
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
            'src' => 'https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap',
            'attributes' => [],
        ],
        'inter' => [
            'type' => 'css',
            'src' => 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap',
            'attributes' => [],
        ],
        'roboto' => [
            'type' => 'css',
            'src' => 'https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap',
            'attributes' => [],
        ],
        'admin_tailwind' => [
            'type' => 'css',
            'src' => 'asset:css/tailwind.css',
            'attributes' => [],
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
    ];

    private array $enqueuedStyles = [];
    private array $enqueuedScripts = [];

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

    public function loadDefaults(): self
    {
        $isDebugTailwind = (isset($_ENV['APP_DEBUG']) && $_ENV['APP_DEBUG'] === 'true') || (class_exists(\App\Core\Config::class) && \App\Core\Config::get('app.debug', false));
        $defaultStyles = ['theme_core', 'fontawesome', 'sweetalert2', 'outfit'];
        $defaultScripts = ['sweetalert2_js', 'theme_app_js'];

        if ($isDebugTailwind) {
            $this->register('tailwind_cdn', 'https://cdn.tailwindcss.com', 'js', [], false);
            $this->enqueue('tailwind_cdn');
        } else {
            $defaultStyles[] = 'admin_tailwind';
        }

        foreach ($defaultStyles as $handle) {
            $this->enqueue($handle);
        }

        foreach ($defaultScripts as $handle) {
            $this->enqueue($handle);
        }

        return $this;
    }

    public function enqueue(string $handle): self
    {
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
        foreach ($this->enqueuedStyles as $handle => $asset) {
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
