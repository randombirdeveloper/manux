<?php

declare(strict_types=1);

use App\Http\Response;
use Extensions\Local\WelcomeBanner\WelcomeBannerProvider;

if (isset($router) && is_object($router) && method_exists($router, 'get')) {
    $router->get('/extensions/welcome-banner/preview', function () {
        $html = WelcomeBannerProvider::renderBanner();
        return Response::html($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }, [], 'welcome_banner.preview');
}

