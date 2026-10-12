<?php

declare(strict_types=1);

namespace App\View\Icons;

final class SvgSpriteRegistry
{
    private static ?self $instance = null;
    private array $icons = [];
    private bool $initialized = false;

    public function __construct()
    {
        $this->loadDefaultIcons();
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function reset(): void
    {
        self::$instance = null;
    }

    public function register(string $name, string $path, string $viewBox = '0 0 24 24'): self
    {
        $normalized = $this->normalizeName($name);
        $this->icons[$normalized] = [
            'path' => $path,
            'viewBox' => $viewBox,
        ];
        return $this;
    }

    public function has(string $name): bool
    {
        return isset($this->icons[$this->normalizeName($name)]);
    }

    public function get(string $name): ?array
    {
        return $this->icons[$this->normalizeName($name)] ?? null;
    }

    public function all(): array
    {
        return $this->icons;
    }

    public function render(string $name, string $class = '', array $attributes = []): string
    {
        $normalized = $this->normalizeName($name);
        $safeClass = htmlspecialchars(trim("icon icon-{$normalized} {$class}"), ENT_QUOTES, 'UTF-8');

        $attrStr = '';
        foreach ($attributes as $key => $val) {
            $safeKey = htmlspecialchars((string)$key, ENT_QUOTES, 'UTF-8');
            $safeVal = htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
            $attrStr .= " {$safeKey}=\"{$safeVal}\"";
        }

        if (isset($this->icons[$normalized])) {
            return "<svg class=\"{$safeClass}\" aria-hidden=\"true\" focusable=\"false\"{$attrStr}><use href=\"#icon-{$normalized}\"></use></svg>";
        }

        return "<i class=\"fa-solid fa-{$normalized} {$safeClass}\" aria-hidden=\"true\"{$attrStr}></i>";
    }

    public function renderSprite(): string
    {
        $symbols = '';
        foreach ($this->icons as $name => $data) {
            $viewBox = htmlspecialchars($data['viewBox'], ENT_QUOTES, 'UTF-8');
            $path = $data['path'];
            $symbols .= "<symbol id=\"icon-{$name}\" viewBox=\"{$viewBox}\"><path fill=\"currentColor\" d=\"{$path}\"/></symbol>";
        }

        return "<svg xmlns=\"http://www.w3.org/2000/svg\" class=\"svg-sprite-container hidden\" style=\"display:none;\" aria-hidden=\"true\"><defs>{$symbols}</defs></svg>";
    }

    public function exportSpriteSvg(): string
    {
        $symbols = '';
        foreach ($this->icons as $name => $data) {
            $viewBox = htmlspecialchars($data['viewBox'], ENT_QUOTES, 'UTF-8');
            $path = $data['path'];
            $symbols .= "  <symbol id=\"icon-{$name}\" viewBox=\"{$viewBox}\">\n    <path fill=\"currentColor\" d=\"{$path}\"/>\n  </symbol>\n";
        }

        return "<svg xmlns=\"http://www.w3.org/2000/svg\">\n<defs>\n{$symbols}</defs>\n</svg>\n";
    }

    public function normalizeName(string $name): string
    {
        $clean = trim($name);
        $clean = preg_replace('/^fa-(solid|regular|brands|light|thin|duotone)\s+/', '', $clean) ?? $clean;
        $clean = preg_replace('/^fa[srbld]\s+/', '', $clean) ?? $clean;
        if (str_starts_with($clean, 'fa-')) {
            $clean = substr($clean, 3);
        }
        return strtolower(trim($clean));
    }

    private function loadDefaultIcons(): void
    {
        if ($this->initialized) {
            return;
        }
        $this->initialized = true;
        foreach (SvgIconDefinitions::all() as $name => $def) {
            $this->register((string)$name, (string)$def['path'], (string)($def['viewBox'] ?? '0 0 24 24'));
        }
    }
}
