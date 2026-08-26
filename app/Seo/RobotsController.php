<?php

declare(strict_types=1);

namespace App\Seo;

use App\Http\Psr7Request;
use App\Http\Psr7Response;

class RobotsController
{
    public function index(Psr7Request $request): Psr7Response
    {
        $adminPath = '/' . (function_exists('admin_prefix') ? admin_prefix() : 'admin') . '/';
        $sitemapUrl = function_exists('site_url') ? site_url('sitemap.xml') : 'http://localhost:8080/sitemap.xml';
        $content = "User-agent: *\nDisallow: {$adminPath}\nDisallow: /api/\nSitemap: {$sitemapUrl}\n";
        return new Psr7Response(200, ['Content-Type' => 'text/plain; charset=UTF-8'], $content);
    }
}

