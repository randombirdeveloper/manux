<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Http\Psr7Response;
use App\Settings\SettingsSchemaManager;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class DemoModeMiddleware implements MiddlewareInterface
{
    private SettingsSchemaManager $settingsManager;

    public function __construct(?SettingsSchemaManager $settingsManager = null)
    {
        $this->settingsManager = $settingsManager ?? new SettingsSchemaManager();
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $demoModeSetting = $this->settingsManager->getSetting('demo_mode', false);
        $demoModeEnv = getenv('DEMO_MODE') === 'true' || getenv('DEMO_MODE') === '1';
        $userDemo = !empty($_SESSION['demo_user']);

        $isDemoActive = (bool)filter_var($demoModeSetting, FILTER_VALIDATE_BOOLEAN) || $demoModeEnv || $userDemo;

        if ($isDemoActive) {
            $method = strtoupper($request->getMethod());
            if (in_array($method, ['POST', 'PUT', 'DELETE', 'PATCH'], true)) {
                $uri = $request->getUri()->getPath();

                // Allow login endpoint so users can test logging in
                if (!str_contains($uri, '/login') && !str_contains($uri, '/auth/login')) {
                    $accept = $request->getHeaderLine('Accept');

                    if (str_contains($accept, 'application/json')) {
                        $response = new Psr7Response(403, ['Content-Type' => 'application/json']);
                        $response->getBody()->write(json_encode([
                            'error' => 'Demo Modu Aktif',
                            'message' => 'Demo modunda veri ekleme, güncelleme veya silme işlemleri yapılamaz. Yalnızca okuma yapabilirsiniz.',
                        ], JSON_UNESCAPED_UNICODE));
                        return $response;
                    }

                    $msg = 'Demo modunda veri ekleme, güncelleme veya silme işlemleri yapılamaz. Yalnızca okuma (SELECT) yapabilirsiniz.';
                    $view = new \App\View\TemplateEngine();
                    $innerHtml = "<div class='card text-center p-8 my-8'><h1 class='text-4xl text-warning mb-4'>⚠️ Demo Modu Aktif</h1><p class='text-lg text-muted mb-6'>" . htmlspecialchars($msg) . "</p><a href='" . url('/') . "' class='btn btn--primary'>Geri Dön</a></div>";
                    
                    try {
                        $html = $view->renderLayout('layouts/main', ['content' => $innerHtml, 'title' => 'Demo Modu Uyarısı']);
                    } catch (\Throwable) {
                        $html = $innerHtml;
                    }

                    $response = new Psr7Response(403, ['Content-Type' => 'text/html; charset=UTF-8']);
                    $response->getBody()->write($html);
                    return $response;
                }
            }
        }

        return $handler->handle($request);
    }
}
