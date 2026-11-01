<?php

declare(strict_types=1);

namespace App\View\Theme;

final class StyleHtmlRenderer
{
    public function renderStyles(array $enqueuedStyles, string $scope, array &$renderedUrls, bool &$preconnectsRendered): string
    {
        $html = '';
        $hasGoogleFont = false;
        $hasCdnjs = false;
        $hasJsdelivr = false;

        foreach ($enqueuedStyles as $asset) {
            $src = (string)($asset['src'] ?? '');
            if (str_contains($src, 'fonts.googleapis.com')) {
                $hasGoogleFont = true;
            }
            if (str_contains($src, 'cdnjs.cloudflare.com')) {
                $hasCdnjs = true;
            }
            if (str_contains($src, 'cdn.jsdelivr.net')) {
                $hasJsdelivr = true;
            }
        }

        if ($hasGoogleFont && !$preconnectsRendered) {
            $html .= "<link rel=\"preconnect\" href=\"https://fonts.googleapis.com\">\n";
            $html .= "<link rel=\"preconnect\" href=\"https://fonts.gstatic.com\" crossorigin>\n";
        }

        if ($hasCdnjs && !$preconnectsRendered) {
            $html .= "<link rel=\"preconnect\" href=\"https://cdnjs.cloudflare.com\" crossorigin>\n";
        }

        if ($hasJsdelivr && !$preconnectsRendered) {
            $html .= "<link rel=\"preconnect\" href=\"https://cdn.jsdelivr.net\" crossorigin>\n";
        }

        if ($hasGoogleFont || $hasCdnjs || $hasJsdelivr) {
            $preconnectsRendered = true;
        }

        foreach ($enqueuedStyles as $handle => $asset) {
            $url = $this->resolveSrc((string)$asset['src']);
            if (isset($renderedUrls[$url])) {
                continue;
            }
            $renderedUrls[$url] = true;
            $attrStr = $this->renderAttributes((array)($asset['attributes'] ?? []));
            $safeHandle = sanitize($handle);
            $html .= "<link rel=\"stylesheet\" id=\"style-{$safeHandle}\" href=\"{$url}\" data-navigation-managed=\"true\"{$attrStr}>\n";
        }

        return $html;
    }

    public function renderScripts(array $enqueuedScripts, string $scope, array &$renderedUrls, bool $footer = true): string
    {
        $html = $footer ? '' : $this->renderModulePreloads($enqueuedScripts);
        foreach ($enqueuedScripts as $handle => $asset) {
            $inFooter = (bool)($asset['in_footer'] ?? true);
            if ($inFooter === $footer) {
                $url = $this->resolveSrc((string)$asset['src']);
                if (isset($renderedUrls[$url])) {
                    continue;
                }
                $renderedUrls[$url] = true;
                $attrStr = $this->renderAttributes((array)($asset['attributes'] ?? []));
                $safeHandle = sanitize($handle);
                $html .= "<script id=\"script-{$safeHandle}\" src=\"{$url}\"{$attrStr}></script>\n";
            }
        }

        return $html;
    }

    private function renderModulePreloads(array $enqueuedScripts): string
    {
        $html = '';
        $seenUrls = [];
        foreach ($enqueuedScripts as $asset) {
            $isFooterModule = (bool)($asset['in_footer'] ?? true)
                && ($asset['attributes']['type'] ?? '') === 'module';
            if (!$isFooterModule) {
                continue;
            }
            $url = $this->resolveSrc((string)$asset['src']);
            if (isset($seenUrls[$url])) {
                continue;
            }
            $seenUrls[$url] = true;
            $html .= "<link rel=\"modulepreload\" href=\"{$url}\">\n";
        }

        return $html;
    }

    public function resolveSrc(string $src): string
    {
        if (str_starts_with($src, 'asset:')) {
            return sanitize(asset(substr($src, 6)));
        }

        if (str_starts_with($src, 'theme_asset_base:')) {
            $path = substr($src, 17);
            if (function_exists('theme_asset')) {
                return sanitize(theme_asset($path, ThemeManifest::BASE_SLUG));
            }
            return sanitize('/themes/default/' . $path);
        }

        if (str_starts_with($src, 'theme_asset:')) {
            $path = substr($src, 12);
            if (function_exists('theme_asset')) {
                return sanitize(theme_asset($path));
            }
            return sanitize('/themes/default/' . $path);
        }

        return sanitize($src);
    }

    public function renderAttributes(array $attributes): string
    {
        if (empty($attributes)) {
            return '';
        }

        $html = '';
        foreach ($attributes as $key => $val) {
            $safeKey = sanitize((string)$key);
            $safeVal = sanitize((string)$val);
            $html .= " {$safeKey}=\"{$safeVal}\"";
        }

        return $html;
    }

    public function getNavigationAssets(array $enqueuedStyles, array $enqueuedScripts, string $scope): array
    {
        $styles = [];
        $seenStyleUrls = [];
        foreach ($enqueuedStyles as $handle => $asset) {
            $url = $this->resolveSrc((string)($asset['src'] ?? ''));
            if (isset($seenStyleUrls[$url])) {
                continue;
            }
            $seenStyleUrls[$url] = true;
            $safeHandle = sanitize((string)$handle);
            $styles[] = [
                'handle' => $safeHandle,
                'id' => "style-{$safeHandle}",
                'url' => $url,
                'attributes' => (array)($asset['attributes'] ?? []),
            ];
        }

        $scripts = [];
        $seenScriptUrls = [];
        foreach ($enqueuedScripts as $handle => $asset) {
            $url = $this->resolveSrc((string)($asset['src'] ?? ''));
            if (isset($seenScriptUrls[$url])) {
                continue;
            }
            $seenScriptUrls[$url] = true;
            $safeHandle = sanitize((string)$handle);
            $attr = (array)($asset['attributes'] ?? []);
            $type = (string)($attr['type'] ?? 'text/javascript');
            $integrity = isset($attr['integrity']) ? (string)$attr['integrity'] : null;
            $crossorigin = isset($attr['crossorigin']) ? (string)$attr['crossorigin'] : null;
            $scripts[] = [
                'handle' => $safeHandle,
                'id' => "script-{$safeHandle}",
                'url' => $url,
                'type' => $type,
                'in_footer' => (bool)($asset['in_footer'] ?? true),
                'attributes' => $attr,
                'integrity' => $integrity,
                'crossorigin' => $crossorigin,
            ];
        }

        return [
            'scope' => $scope,
            'styles' => $styles,
            'scripts' => $scripts,
        ];
    }

    public function renderNavigationManifest(array $enqueuedStyles, array $enqueuedScripts, string $scope): string
    {
        $manifest = $this->getNavigationAssets($enqueuedStyles, $enqueuedScripts, $scope);
        $json = json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return "<script id=\"navigation-assets\" type=\"application/json\">{$json}</script>\n";
    }
}
