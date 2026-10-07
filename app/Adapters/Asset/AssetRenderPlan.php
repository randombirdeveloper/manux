<?php

declare(strict_types=1);

namespace App\Adapters\Asset;

final class AssetRenderPlan
{
    private array $scripts;
    private array $styles;

    public function __construct(array $scripts = [], array $styles = [])
    {
        $this->scripts = $scripts;
        $this->styles = $styles;
    }

    public function getScripts(): array
    {
        return $this->scripts;
    }

    public function getStyles(): array
    {
        return $this->styles;
    }

    public function renderStylesHtml(): string
    {
        $tags = [];
        foreach ($this->styles as $style) {
            $src = htmlspecialchars((string)($style['src'] ?? $style['path'] ?? ''), ENT_QUOTES, 'UTF-8');
            $media = htmlspecialchars((string)($style['media'] ?? 'all'), ENT_QUOTES, 'UTF-8');
            $tags[] = "<link rel=\"stylesheet\" href=\"{$src}\" media=\"{$media}\">";
        }
        return implode("\n    ", $tags);
    }

    public function renderScriptsHtml(): string
    {
        $tags = [];
        foreach ($this->scripts as $script) {
            $src = htmlspecialchars((string)($script['src'] ?? $script['path'] ?? ''), ENT_QUOTES, 'UTF-8');
            $type = (string)($script['type'] ?? 'module');
            $loading = (string)($script['loading'] ?? 'defer');

            $attr = "type=\"{$type}\"";
            if ($loading === 'defer' && $type !== 'module') {
                $attr .= " defer";
            } elseif ($loading === 'async') {
                $attr .= " async";
            }

            $tags[] = "<script src=\"{$src}\" {$attr}></script>";
        }
        return implode("\n    ", $tags);
    }
}
