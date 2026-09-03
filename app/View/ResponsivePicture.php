<?php

declare(strict_types=1);

namespace App\View;

final class ResponsivePicture
{
    public static function render(string $fallback, array $variants, string $alt, string $className = ''): string
    {
        $webp = self::srcset($variants['webp'] ?? []);
        $avif = self::srcset($variants['avif'] ?? []);
        $safeFallback = htmlspecialchars($fallback, ENT_QUOTES, 'UTF-8');
        $safeAlt = htmlspecialchars($alt, ENT_QUOTES, 'UTF-8');
        $safeClass = htmlspecialchars($className, ENT_QUOTES, 'UTF-8');
        $sources = '';

        if ($avif !== '') {
            $sources .= '<source type="image/avif" srcset="' . htmlspecialchars($avif, ENT_QUOTES, 'UTF-8') . '">';
        }
        if ($webp !== '') {
            $sources .= '<source type="image/webp" srcset="' . htmlspecialchars($webp, ENT_QUOTES, 'UTF-8') . '">';
        }

        return '<picture>' . $sources . '<img src="' . $safeFallback . '" alt="' . $safeAlt . '" class="' . $safeClass . '" loading="lazy" decoding="async"></picture>';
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
