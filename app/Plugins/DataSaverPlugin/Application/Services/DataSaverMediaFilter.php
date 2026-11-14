<?php

declare(strict_types=1);

namespace App\Plugins\DataSaverPlugin\Application\Services;

use App\Plugins\DataSaverPlugin\DataSaverPlugin;

final class DataSaverMediaFilter
{
    public static function filterHtml(string $html): string
    {
        if (!DataSaverPlugin::isAttached() || $html === '') {
            return $html;
        }

        if (str_contains($html, 'admin-ui') || str_contains($html, 'admin-shell') || str_contains($html, 'admin-app') || str_contains($html, 'admin-main-content')) {
            return $html;
        }

        if (stripos($html, '<img') !== false) {
            $html = self::filterImages($html);
        }
        if (stripos($html, '<source') !== false) {
            $html = self::filterPictureSources($html);
        }
        if (stripos($html, '<image') !== false) {
            $html = self::filterSvgImages($html);
        }
        if (stripos($html, '<input') !== false) {
            $html = self::filterImageInputs($html);
        }
        if (stripos($html, '<video') !== false) {
            $html = self::filterVideos($html);
        }
        if (stripos($html, '<audio') !== false) {
            $html = self::filterAudios($html);
        }
        if (stripos($html, '<iframe') !== false) {
            $html = self::filterIframes($html);
        }
        if (stripos($html, 'url(') !== false) {
            $html = self::filterBackgroundImages($html);
        }

        return $html;
    }

    private static function isExempt(string $tag): bool
    {
        if (str_contains($tag, 'data-no-data-saver') || str_contains($tag, 'data-saver-adapted')) {
            return true;
        }

        return false;
    }

    private static function filterImages(string $html): string
    {
        return (string)preg_replace_callback('/<noscript\b[^>]*>.*?<\/noscript>|<img\b([^>]*?)(?:\/)?>/is', function (array $matches): string {
            if (!isset($matches[1])) {
                return $matches[0];
            }
            $tag = $matches[0];
            $attrs = $matches[1];

            if (self::isExempt($tag) || str_contains($attrs, 'data-src=')) {
                return $tag;
            }

            if (!preg_match('/\bsrc=[\'"]([^\'"]+)[\'"]/i', $attrs, $srcMatch)) {
                return $tag;
            }

            $src = $srcMatch[1];
            if (str_starts_with($src, 'data:image/svg+xml')) {
                return $tag;
            }

            $isAvatar = (bool)preg_match('/\bclass=[\'"][^\'"]*(?:avatar|user-avatar|profile-avatar|[a-z0-9_-]*avatar[a-z0-9_-]*)[^\'"]*[\'"]/i', $attrs)
                || str_contains($attrs, 'data-avatar-img')
                || str_contains($attrs, 'data-media-type="avatar"')
                || str_contains($attrs, 'data-media-type=\'avatar\'');
            $mediaType = $isAvatar ? 'avatar' : 'image';

            $newAttrs = preg_replace('/\bsrc=[\'"][^\'"]*[\'"]/i', 'data-src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '"', $attrs);
            if (preg_match('/\bsrcset=[\'"]([^\'"]+)[\'"]/i', (string)$newAttrs, $srcSetMatch)) {
                $newAttrs = preg_replace('/\bsrcset=[\'"][^\'"]*[\'"]/i', 'data-srcset="' . htmlspecialchars($srcSetMatch[1], ENT_QUOTES, 'UTF-8') . '"', (string)$newAttrs);
            }

            if (preg_match('/\bclass=[\'"]([^\'"]*)[\'"]/i', (string)$newAttrs, $classMatch)) {
                $classes = trim($classMatch[1] . ' data-saver-media');
                $newAttrs = preg_replace('/\bclass=[\'"][^\'"]*[\'"]/i', 'class="' . $classes . '"', (string)$newAttrs);
            } else {
                $newAttrs .= ' class="data-saver-media"';
            }

            $newAttrs .= ' data-media-type="' . $mediaType . '"';

            $noscript = '<noscript>' . $tag . '</noscript>';

            return '<img ' . trim((string)$newAttrs) . ' />' . $noscript;
        }, $html);
    }

    private static function filterPictureSources(string $html): string
    {
        return (string)preg_replace_callback('/<source\b([^>]*?\bsrcset=[\'"][^\'"]+[\'"][^>]*?)(?:\/)?>/i', function (array $matches): string {
            if (self::isExempt($matches[0]) || str_contains($matches[1], 'data-srcset=')) {
                return $matches[0];
            }

            $attrs = (string)preg_replace_callback('/\bsrcset=[\'"]([^\'"]+)[\'"]/i', static function (array $sourceMatch): string {
                return 'data-srcset="' . htmlspecialchars($sourceMatch[1], ENT_QUOTES, 'UTF-8') . '"';
            }, $matches[1]);

            return '<source ' . trim($attrs) . ' />';
        }, $html);
    }

    private static function filterSvgImages(string $html): string
    {
        return (string)preg_replace_callback('/<image\b([^>]*?)(?:\/)?>/i', function (array $matches): string {
            if (self::isExempt($matches[0]) || str_contains($matches[1], 'data-saver-href=')) {
                return $matches[0];
            }

            $attrs = $matches[1];
            $attrs = preg_replace_callback('/(?<![-\w])(?:xlink:)?href=[\'"]([^\'"]+)[\'"]/i', static function (array $hrefMatch): string {
                return 'data-saver-href="' . htmlspecialchars($hrefMatch[1], ENT_QUOTES, 'UTF-8') . '"';
            }, $attrs, 1, $count);
            if ($count === 0) {
                return $matches[0];
            }

            return '<image ' . trim((string)$attrs) . ' data-saver-svg-image="1" />';
        }, $html);
    }

    private static function filterImageInputs(string $html): string
    {
        return (string)preg_replace_callback('/<input\b([^>]*\btype=[\'"]image[\'"][^>]*)>/i', function (array $matches): string {
            if (self::isExempt($matches[0]) || str_contains($matches[1], 'data-src=')) {
                return $matches[0];
            }

            $attrs = preg_replace_callback('/\bsrc=[\'"]([^\'"]+)[\'"]/i', static function (array $srcMatch): string {
                return 'data-src="' . htmlspecialchars($srcMatch[1], ENT_QUOTES, 'UTF-8') . '"';
            }, $matches[1], 1, $count);
            if ($count === 0) {
                return $matches[0];
            }

            return '<input ' . trim((string)$attrs) . ' data-saver-input-image="1">';
        }, $html);
    }

    private static function filterVideos(string $html): string
    {
        return (string)preg_replace_callback('/<video\b([^>]*?)>(.*?)<\/video>/is', function (array $matches): string {
            $attrs = $matches[1];
            $body = $matches[2];

            if (self::isExempt($matches[0])) {
                return $matches[0];
            }

            $newAttrs = $attrs;
            if (preg_match('/\bposter=[\'"]([^\'"]+)[\'"]/i', $attrs, $posterMatch)) {
                $newAttrs = preg_replace('/\bposter=[\'"][^\'"]*[\'"]/i', 'data-poster="' . htmlspecialchars($posterMatch[1], ENT_QUOTES, 'UTF-8') . '"', (string)$newAttrs);
            }
            if (preg_match('/\bsrc=[\'"]([^\'"]+)[\'"]/i', $attrs, $srcMatch)) {
                $newAttrs = preg_replace('/\bsrc=[\'"][^\'"]*[\'"]/i', 'data-src="' . htmlspecialchars($srcMatch[1], ENT_QUOTES, 'UTF-8') . '"', (string)$newAttrs);
            }

            $newAttrs = preg_replace('/\bautoplay\b/i', '', (string)$newAttrs);
            if (preg_match('/\bpreload=[\'"][^\'"]*[\'"]/i', (string)$newAttrs)) {
                $newAttrs = preg_replace('/\bpreload=[\'"][^\'"]*[\'"]/i', 'preload="none"', (string)$newAttrs);
            } else {
                $newAttrs .= ' preload="none"';
            }

            $newAttrs .= ' data-media-type="video" data-saver-media';

            $newBody = (string)preg_replace_callback('/<source\b([^>]*?)(?:\/)?>/i', function (array $sMatches): string {
                $sAttrs = $sMatches[1];
                if (preg_match('/\bsrc=[\'"]([^\'"]+)[\'"]/i', $sAttrs, $sSrc)) {
                    $sAttrs = preg_replace('/\bsrc=[\'"][^\'"]*[\'"]/i', 'data-src="' . htmlspecialchars($sSrc[1], ENT_QUOTES, 'UTF-8') . '"', $sAttrs);
                }
                return '<source ' . trim((string)$sAttrs) . ' />';
            }, $body);

            return '<video ' . trim((string)$newAttrs) . '>' . $newBody . '</video>';
        }, $html);
    }

    private static function filterAudios(string $html): string
    {
        return (string)preg_replace_callback('/<audio\b([^>]*?)>(.*?)<\/audio>/is', function (array $matches): string {
            $attrs = $matches[1];
            $body = $matches[2];

            if (self::isExempt($matches[0])) {
                return $matches[0];
            }

            $newAttrs = $attrs;
            if (preg_match('/\bsrc=[\'"]([^\'"]+)[\'"]/i', $attrs, $srcMatch)) {
                $newAttrs = preg_replace('/\bsrc=[\'"][^\'"]*[\'"]/i', 'data-src="' . htmlspecialchars($srcMatch[1], ENT_QUOTES, 'UTF-8') . '"', (string)$newAttrs);
            }

            $newAttrs = preg_replace('/\bautoplay\b/i', '', (string)$newAttrs);
            if (preg_match('/\bpreload=[\'"][^\'"]*[\'"]/i', (string)$newAttrs)) {
                $newAttrs = preg_replace('/\bpreload=[\'"][^\'"]*[\'"]/i', 'preload="none"', (string)$newAttrs);
            } else {
                $newAttrs .= ' preload="none"';
            }

            $newAttrs .= ' data-media-type="audio" data-saver-media';

            $newBody = (string)preg_replace_callback('/<source\b([^>]*?)(?:\/)?>/i', function (array $sMatches): string {
                $sAttrs = $sMatches[1];
                if (preg_match('/\bsrc=[\'"]([^\'"]+)[\'"]/i', $sAttrs, $sSrc)) {
                    $sAttrs = preg_replace('/\bsrc=[\'"][^\'"]*[\'"]/i', 'data-src="' . htmlspecialchars($sSrc[1], ENT_QUOTES, 'UTF-8') . '"', $sAttrs);
                }
                return '<source ' . trim((string)$sAttrs) . ' />';
            }, $body);

            return '<audio ' . trim((string)$newAttrs) . '>' . $newBody . '</audio>';
        }, $html);
    }

    private static function filterIframes(string $html): string
    {
        return (string)preg_replace_callback('/<iframe\b([^>]*?)>(.*?)<\/iframe>/is', function (array $matches): string {
            $attrs = $matches[1];
            $body = $matches[2];

            if (self::isExempt($matches[0]) || str_contains($attrs, 'data-src=')) {
                return $matches[0];
            }

            if (!preg_match('/\bsrc=[\'"]([^\'"]+)[\'"]/i', $attrs, $srcMatch)) {
                return $matches[0];
            }

            $src = $srcMatch[1];
            $newAttrs = preg_replace('/\bsrc=[\'"][^\'"]*[\'"]/i', 'data-src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '"', $attrs);

            if (preg_match('/\bclass=[\'"]([^\'"]*)[\'"]/i', (string)$newAttrs, $classMatch)) {
                $classes = trim($classMatch[1] . ' data-saver-media');
                $newAttrs = preg_replace('/\bclass=[\'"][^\'"]*[\'"]/i', 'class="' . $classes . '"', (string)$newAttrs);
            } else {
                $newAttrs .= ' class="data-saver-media"';
            }

            $newAttrs .= ' data-media-type="iframe"';

            return '<iframe ' . trim((string)$newAttrs) . '>' . $body . '</iframe>';
        }, $html);
    }

    private static function filterBackgroundImages(string $html): string
    {
        return (string)preg_replace_callback('/<([a-zA-Z0-9]+)\b([^>]*?\bstyle=[\'"][^\'"]*background(?:-image)?\s*:[^\'"]*url\(([^)]+)\)[^\'"]*[\'"][^>]*)>/i', function (array $matches): string {
            $tag = $matches[1];
            $attrs = $matches[2];
            $bgUrl = trim($matches[3], "'\" \t\n\r\0\x0B");

            if (self::isExempt($matches[0]) || str_contains($attrs, 'data-bg-image=')) {
                return $matches[0];
            }

            $newAttrs = preg_replace('/background(?:-image)?\s*:[^;]*url\([^)]+\)[^;]*;?/i', '', $attrs);
            $newAttrs = preg_replace('/\s*\bstyle=([\'"])\s*;?\s*\1/i', '', (string)$newAttrs);
            $newAttrs .= ' data-bg-image="' . htmlspecialchars($bgUrl, ENT_QUOTES, 'UTF-8') . '"';

            if (preg_match('/\bclass=[\'"]([^\'"]*)[\'"]/i', (string)$newAttrs, $classMatch)) {
                $classes = trim($classMatch[1] . ' data-saver-bg');
                $newAttrs = preg_replace('/\bclass=[\'"][^\'"]*[\'"]/i', 'class="' . $classes . '"', (string)$newAttrs);
            } else {
                $newAttrs .= ' class="data-saver-bg"';
            }

            return '<' . $tag . ' ' . trim((string)$newAttrs) . '>';
        }, $html);
    }
}
