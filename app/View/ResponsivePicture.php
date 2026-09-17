<?php

declare(strict_types=1);

namespace App\View;

final class ResponsivePicture
{
    public static function render(
        string $fallback,
        array $variants,
        string $alt,
        string $className = '',
        ?int $width = 800,
        ?int $height = 450,
        string $loading = 'lazy',
        ?string $fetchpriority = null,
        ?string $sizes = null
    ): string {
        $webp = self::srcset($variants['webp'] ?? []);
        $avif = self::srcset($variants['avif'] ?? []);
        $safeFallback = sanitize($fallback);
        $safeAlt = sanitize($alt);
        $safeClass = sanitize($className);
        $dimensionAttrs = '';
        if ($width !== null && $width > 0) {
            $dimensionAttrs .= ' width="' . $width . '"';
        }
        if ($height !== null && $height > 0) {
            $dimensionAttrs .= ' height="' . $height . '"';
        }

        $sizesValue = $sizes ?? '(max-width: 640px) 100vw, (max-width: 1024px) 75vw, 800px';
        $sizesAttr = ' sizes="' . sanitize($sizesValue) . '"';
        $sources = '';

        if ($avif !== '') {
            $sources .= '<source type="image/avif" srcset="' . sanitize($avif) . '"' . $sizesAttr . '>';
        }
        if ($webp !== '') {
            $sources .= '<source type="image/webp" srcset="' . sanitize($webp) . '"' . $sizesAttr . '>';
        }

        $safeLoading = in_array($loading, ['lazy', 'eager'], true) ? $loading : 'lazy';
        $loadingAttr = ' loading="' . $safeLoading . '"';
        $decodingAttr = $safeLoading === 'lazy' ? ' decoding="async"' : '';
        $priorityAttr = '';
        if ($fetchpriority !== null && in_array($fetchpriority, ['high', 'low', 'auto'], true)) {
            $priorityAttr = ' fetchpriority="' . $fetchpriority . '"';
        }

        return '<picture>' . $sources . '<img src="' . $safeFallback . '" alt="' . $safeAlt . '" class="' . $safeClass . '"' . $dimensionAttrs . $loadingAttr . $decodingAttr . $priorityAttr . '></picture>';
    }

    private static function srcset(array $variants): string
    {
        $sources = [];
        foreach ($variants as $width => $path) {
            if (is_numeric($width) && is_string($path) && $path !== '') {
                $sources[] = $path . ' ' . (int)$width . 'w';
            }
        }

        return implode(', ', $sources);
    }
}
