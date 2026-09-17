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
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }

        $demoModeSetting = $this->settingsManager->getSetting('demo_mode', false);
        $demoModeEnv = getenv('DEMO_MODE') === 'true' || getenv('DEMO_MODE') === '1';
        $userDemo = !empty($_SESSION['demo_user']);

        $isDemoActive = (bool)filter_var($demoModeSetting, FILTER_VALIDATE_BOOLEAN) || $demoModeEnv || $userDemo;

        if ($isDemoActive) {
            $method = strtoupper($request->getMethod());
            if (in_array($method, ['POST', 'PUT', 'DELETE', 'PATCH'], true)) {
                $uri = $request->getUri()->getPath();

                $routeName = (string)($request->getAttribute('route_name') ?? '');
                $allowedRouteNames = ['login', 'login.post', 'logout', 'admin.login', 'admin.login.post', 'admin.logout'];
                $isAuthAllowed = ($routeName !== '' && in_array($routeName, $allowedRouteNames, true));

                if (!$isAuthAllowed) {
                    $allowedPaths = [];
                    if (class_exists(\App\Core\Routing\RouteCatalog::class)) {
                        $catalog = \App\Core\Routing\RouteCatalog::getDefaultInstance();
                        foreach ($allowedRouteNames as $name) {
                            $def = $catalog->get($name);
                            if ($def !== null) {
                                foreach ($catalog->getPathResolver()->resolveRegistrationPaths($def) as $rp) {
                                    $allowedPaths[] = '/' . trim($rp, '/');
                                }
                            }
                        }
                    }
                    $normalizedUri = '/' . trim($uri, '/');
                    if (in_array($normalizedUri, array_unique($allowedPaths), true)) {
                        $isAuthAllowed = true;
                    }
                }

                if (!$isAuthAllowed) {
                    $accept = $request->getHeaderLine('Accept');

                    if (str_contains($accept, 'application/json')) {
                        $response = new Psr7Response(403, ['Content-Type' => 'application/json']);
                        $response->getBody()->write((string)json_encode([
                            'error' => __('admin.modules.settings.demo_mode'),
                            'message' => __('errors.forbidden'),
                        ], JSON_UNESCAPED_UNICODE));
                        return $response;
                    }

                    $msg = __('errors.forbidden');
                    $view = new \App\View\TemplateEngine();
                    $innerHtml = "<div class='card text-center p-8 my-8'><h1 class='text-4xl text-warning mb-4'><i class='fa-solid fa-triangle-exclamation mr-2 text-warning'></i>" . sanitize(__('admin.modules.settings.demo_mode')) . "</h1><p class='text-lg text-muted mb-6'>" . sanitize($msg) . "</p><a href='" . sanitize(route('forum.index')) . "' class='btn btn--primary'>" . sanitize(__('admin.error_page.back_to_home')) . "</a></div>";
                    
                    try {
                        $html = $view->render('errors/404', ['message' => $msg], 'layouts/main');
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
