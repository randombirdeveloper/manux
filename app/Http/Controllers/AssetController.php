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
        $baseDir = dirname(__DIR__, 2) . '/themes';
        return $this->serveStaticFile($baseDir, $path);
    }

    public function servePublicAsset(string $path = ''): Psr7Response
    {
        $baseDir = dirname(__DIR__, 2) . '/public/assets';
        return $this->serveStaticFile($baseDir, $path);
    }

    private function serveStaticFile(string $baseDir, string $relativePath): Psr7Response
    {
        $cleanPath = ltrim(str_replace(['../', '..\\'], '', $relativePath), '/');
        $fullPath = rtrim($baseDir, '/') . '/' . $cleanPath;

        if (!file_exists($fullPath) || !is_file($fullPath)) {
            return new Psr7Response(404, ['Content-Type' => 'text/plain'], '404 Not Found');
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
            'ico' => 'image/x-icon',
        ];

        $contentType = $mimeTypes[$ext] ?? 'text/plain';
        $content = file_get_contents($fullPath) ?: '';

        return new Psr7Response(200, [
            'Content-Type' => $contentType,
            'Cache-Control' => 'public, max-age=604800',
        ], $content);
    }
}
