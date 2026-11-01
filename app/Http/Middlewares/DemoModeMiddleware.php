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
    private ?SettingsSchemaManager $settingsManager;

    public function __construct(?SettingsSchemaManager $settingsManager = null)
    {
        $this->settingsManager = $settingsManager;
    }

    private function resolveSettingsManager(): SettingsSchemaManager
    {
        return $this->settingsManager ??= (function_exists('app') && app()->has(SettingsSchemaManager::class)
            ? app(SettingsSchemaManager::class)
            : new SettingsSchemaManager());
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $method = strtoupper($request->getMethod());
        if (!in_array($method, ['POST', 'PUT', 'DELETE', 'PATCH'], true)) {
            return $handler->handle($request);
        }

        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }

        $demoModeEnv = getenv('DEMO_MODE') === 'true' || getenv('DEMO_MODE') === '1';
        $userDemo = !empty($_SESSION['demo_user']);
        $demoModeSetting = ($demoModeEnv || $userDemo)
            ? true
            : $this->resolveSettingsManager()->getSetting('demo_mode', false);

        $isDemoActive = (bool)filter_var($demoModeSetting, FILTER_VALIDATE_BOOLEAN) || $demoModeEnv || $userDemo;

        if ($isDemoActive) {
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

                $msg = (string)__('errors.forbidden');
                $view = function_exists('app') && app()->has(\App\View\TemplateEngine::class)
                    ? app(\App\View\TemplateEngine::class)
                    : new \App\View\TemplateEngine();

                try {
                    $html = $view->render('errors/403', [
                        'pageTitle' => (string)__('admin.modules.settings.demo_mode'),
                        'pageContent' => $msg,
                    ], 'layouts/main');
                } catch (\Throwable) {
                    $html = sanitize($msg);
                }

                $response = new Psr7Response(403, ['Content-Type' => 'text/html; charset=UTF-8']);
                $response->getBody()->write($html);
                return $response;
            }
        }

        return $handler->handle($request);
    }
}
