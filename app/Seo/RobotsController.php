<?php

declare(strict_types=1);

namespace App\Seo;

use App\Http\Psr7Request;
use App\Http\Psr7Response;

class RobotsController
{
    public function index(Psr7Request $request): Psr7Response
    {
        $adminDir = function_exists('admin_dir') ? admin_dir() : (function_exists('admin_prefix') ? admin_prefix() : 'admin');
        $disallows = ['/' . trim($adminDir, '/') . '/'];

        if (function_exists('__')) {
            $supportedLocales = supported_locales();
            foreach ($supportedLocales as $loc) {
                $transAdmin = __('routes.admin_prefix', [], $loc);
                if ($transAdmin !== '' && $transAdmin !== 'routes.admin_prefix' && !str_starts_with($transAdmin, 'routes.')) {
                    $disallows[] = '/' . trim($transAdmin, '/') . '/';
                }
            }
        }

        $disallowRouteNames = [
            'notifications.index',
            'conversations.index',
            'user.sessions.index',
        ];
        if (class_exists(\App\Core\Routing\RouteCatalog::class)) {
            $catalog = \App\Core\Routing\RouteCatalog::getDefaultInstance();
            foreach ($disallowRouteNames as $name) {
                if ($catalog->has($name)) {
                    $def = $catalog->get($name);
                    if ($def !== null) {
                        foreach ($catalog->getPathResolver()->resolveRegistrationPaths($def) as $rp) {
                            $disallows[] = '/' . trim($rp, '/') . '/';
                        }
                    }
                }
            }
        }

        $disallows[] = '/api/';
        $disallows[] = '/auth/';
        $disallows = array_values(array_unique($disallows));

        $sitemapUrl = function_exists('route') ? route('seo.sitemap') : '';

        $lines = ['User-agent: *'];
        foreach ($disallows as $path) {
            $lines[] = 'Disallow: ' . $path;
        }
        $lines[] = 'Sitemap: ' . $sitemapUrl;
        $lines[] = '';

        $content = implode("\n", $lines);
        return new Psr7Response(200, ['Content-Type' => 'text/plain; charset=UTF-8'], $content);
    }
}

