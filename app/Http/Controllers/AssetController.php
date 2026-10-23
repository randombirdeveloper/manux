<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Psr7Response;
use Psr\Http\Message\ServerRequestInterface;

class AssetController
{
    public function theme(ServerRequestInterface $request, string $path = ''): Psr7Response
    {
        return $this->serveThemeAsset($path);
    }

    public function public(ServerRequestInterface $request, string $path = ''): Psr7Response
    {
        return $this->servePublicAsset($path);
    }

    public function serveThemeAsset(string $path = ''): Psr7Response
    {
        $segments = explode('/', trim(str_replace('\\', '/', $path), '/'));
        $theme = \App\Security\PathSanitizer::sanitizeFilename((string)($segments[0] ?? ''));
        if ($theme === '' || ($segments[1] ?? '') !== 'assets') {
            return $this->notFound();
        }
        $themeManager = new \App\View\ThemeManager();
        $themeDirectory = $themeManager->resolveThemeDirectory($theme);
        if ($themeDirectory === null) {
            return $this->notFound();
        }
        $assetPath = implode('/', array_slice($segments, 2));
        return $this->serveStaticFile($themeDirectory . '/assets', $assetPath);
    }

    public function servePublicAsset(string $path = ''): Psr7Response
    {
        $baseDir = \App\Core\Path::public('assets');
        return $this->serveStaticFile($baseDir, $path);
    }

    private function serveStaticFile(string $baseDir, string $relativePath): Psr7Response
    {
        $cleanPath = ltrim(str_replace(['../', '..\\'], '', $relativePath), '/');
        $realBase = realpath($baseDir);
        $fullPath = $realBase === false ? false : realpath($realBase . '/' . $cleanPath);

        if ($realBase === false || $fullPath === false || !str_starts_with($fullPath, $realBase . DIRECTORY_SEPARATOR) || !is_file($fullPath)) {
            return $this->notFound();
        }

        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $mimeTypes = [
            'css' => 'text/css; charset=UTF-8',
            'js' => 'application/javascript; charset=UTF-8',
            'mjs' => 'application/javascript; charset=UTF-8',
            'json' => 'application/json; charset=UTF-8',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            'woff' => 'font/woff',
            'woff2' => 'font/woff2',
            'ttf' => 'font/ttf',
            'otf' => 'font/otf',
            'avif' => 'image/avif',
            'ico' => 'image/x-icon',
        ];

        if (!isset($mimeTypes[$ext])) {
            return $this->notFound();
        }
        $contentType = $mimeTypes[$ext];
        $content = file_get_contents($fullPath) ?: '';

        $headers = [
            'Content-Type' => $contentType,
            'Cache-Control' => 'public, max-age=604800',
            'X-Content-Type-Options' => 'nosniff',
        ];
        if ($ext === 'svg') {
            $headers['Content-Security-Policy'] = "default-src 'none'; style-src 'unsafe-inline'; sandbox";
        }

        return new Psr7Response(200, $headers, $content);
    }

    private function notFound(): Psr7Response
    {
        return new Psr7Response(404, ['Content-Type' => 'text/plain; charset=UTF-8'], (string)__('errors.not_found'));
    }
}
