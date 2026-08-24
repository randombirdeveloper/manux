<?php

declare(strict_types=1);

namespace App\Seo;

use App\Http\Psr7Request;
use App\Http\Psr7Response;

class RobotsController
{
    public function index(Psr7Request $request): Psr7Response
    {
        $content = "User-agent: *\nDisallow: /admin/\nDisallow: /api/\nSitemap: http://localhost:8080/sitemap.xml\n";
        return new Psr7Response(200, ['Content-Type' => 'text/plain; charset=UTF-8'], $content);
    }
}

