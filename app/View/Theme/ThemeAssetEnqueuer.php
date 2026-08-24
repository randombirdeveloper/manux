<?php

declare(strict_types=1);

namespace App\View\Theme;

class ThemeAssetEnqueuer
{
    private static ?ThemeAssetEnqueuer $instance = null;
    private array $styles = [];
    private array $scripts = [];

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function enqueueStyle(string $handle, string $src, array $deps = [], string $version = '1.0.0'): void
    {
        $this->styles[$handle] = [
            'src' => $src,
            'deps' => $deps,
            'version' => $version,
        ];
    }

    public function enqueueScript(string $handle, string $src, array $deps = [], string $version = '1.0.0', bool $inFooter = true): void
    {
        $this->scripts[$handle] = [
            'src' => $src,
            'deps' => $deps,
            'version' => $version,
            'in_footer' => $inFooter,
        ];
    }

    public function renderStyles(): string
    {
        $html = '';
        foreach ($this->styles as $handle => $asset) {
            $src = $asset['src'];
            if (!str_starts_with($src, 'http://') && !str_starts_with($src, 'https://')) {
                $src = asset($src);
            }
            $url = htmlspecialchars($src) . '?v=' . $asset['version'];
            $html .= "<link rel='stylesheet' id='style-{$handle}' href='{$url}' />\n";
        }
        return $html;
    }

    public function renderScripts(bool $footer = true): string
    {
        $html = '';
        foreach ($this->scripts as $handle => $asset) {
            if ($asset['in_footer'] === $footer) {
                $src = $asset['src'];
                if (!str_starts_with($src, 'http://') && !str_starts_with($src, 'https://')) {
                    $src = asset($src);
                }
                $url = htmlspecialchars($src) . '?v=' . $asset['version'];
                $html .= "<script type='module' id='script-{$handle}' src='{$url}'></script>\n";
            }
        }
        return $html;
    }

    public function clear(): void
    {
        $this->styles = [];
        $this->scripts = [];
    }
}

