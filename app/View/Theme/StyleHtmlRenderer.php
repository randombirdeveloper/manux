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

        foreach ($enqueuedStyles as $asset) {
            $src = (string)($asset['src'] ?? '');
            if (str_contains($src, 'fonts.googleapis.com')) {
                $hasGoogleFont = true;
            }
            if (str_contains($src, 'cdnjs.cloudflare.com')) {
                $hasCdnjs = true;
            }
        }

        if ($hasGoogleFont && !$preconnectsRendered) {
            $html .= "<link rel=\"preconnect\" href=\"https://fonts.googleapis.com\">\n";
            $html .= "<link rel=\"preconnect\" href=\"https://fonts.gstatic.com\" crossorigin>\n";
        }

        if ($hasCdnjs && !$preconnectsRendered) {
            $html .= "<link rel=\"preconnect\" href=\"https://cdnjs.cloudflare.com\">\n";
        }

        if ($hasGoogleFont || $hasCdnjs) {
            $preconnectsRendered = true;
        }

        foreach ($enqueuedStyles as $handle => $asset) {
            if ($scope !== 'admin' && ($handle === 'admin_tailwind' || $handle === 'tailwind_cdn')) {
                continue;
            }
            $url = $this->resolveSrc((string)$asset['src']);
            if (isset($renderedUrls[$url])) {
                continue;
            }
            $renderedUrls[$url] = true;
            $attrStr = $this->renderAttributes((array)($asset['attributes'] ?? []));
            $safeHandle = sanitize($handle);
            $html .= "<link rel=\"stylesheet\" id=\"style-{$safeHandle}\" href=\"{$url}\"{$attrStr}>\n";
        }

        return $html;
    }

    public function renderScripts(array $enqueuedScripts, string $scope, array &$renderedUrls, bool $footer = true): string
    {
        $html = '';
        foreach ($enqueuedScripts as $handle => $asset) {
            if ($scope !== 'admin' && ($handle === 'admin_tailwind' || $handle === 'tailwind_cdn')) {
                continue;
            }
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

    public function resolveSrc(string $src): string
    {
        if (str_starts_with($src, 'asset:')) {
            return sanitize(asset(substr($src, 6)));
        }

        if (str_starts_with($src, 'theme_asset:')) {
            $path = substr($src, 12);
            if (function_exists('theme_asset')) {
                return sanitize(theme_asset($path, 'default'));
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
}
