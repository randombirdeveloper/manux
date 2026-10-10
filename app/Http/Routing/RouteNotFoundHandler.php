<?php

declare(strict_types=1);

namespace App\Http\Routing;

use App\Core\Container;
use App\Http\Psr7Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class RouteNotFoundHandler
{
    public function __construct(private Container $container)
    {
    }

    public function handleNotFound(ServerRequestInterface $request, string $uri): ResponseInterface
    {
        \App\View\TemplateEngine::clearShared();
        \App\View\TemplateEngine::share([
            'currentRouteName' => 'errors.404',
            'routeMetadata' => [],
            'navigation' => [
                'home' => false,
                'search' => false,
                'create' => false,
                'notifications' => false,
                'profile' => false,
                'thread' => false,
            ],
        ]);

        $view = new \App\View\TemplateEngine();
        $adminDir = function_exists('admin_dir') ? admin_dir() : (function_exists('admin_prefix') ? admin_prefix() : 'admin');
        $adminBasePath = '/' . trim($adminDir, '/');
        $adminDashboardPath = function_exists('route_path') ? route_path('admin.dashboard') : $adminBasePath;
        $isAdminRequest = $uri === $adminBasePath
            || str_starts_with($uri, $adminBasePath . '/')
            || $uri === $adminDashboardPath
            || str_starts_with($uri, $adminDashboardPath . '/');
        $acceptsJson = str_starts_with($uri, '/api/') || str_contains($request->getHeaderLine('Accept'), 'application/json');
        if ($acceptsJson) {
            return $this->problemResponse(404, __('errors.not_found'), __('errors.not_found'), $uri);
        }

        if ($isAdminRequest) {
            $pageHtml = $view->render('admin/errors/404', [
                'pageTitle' => __('admin.login.not_found_title'),
            ], null);
        } else {
            $settingsManager = $this->container->has(\App\Settings\SettingsSchemaManager::class)
                ? $this->container->get(\App\Settings\SettingsSchemaManager::class)
                : new \App\Settings\SettingsSchemaManager();
            $rawCustomTitle = (string)$settingsManager->getSetting('custom_404_title', '');
            $rawCustomContent = (string)$settingsManager->getSetting('custom_404_content', '');

            $customTitle = ($rawCustomTitle !== '' && $rawCustomTitle !== 'admin.login.not_found_title')
                ? $rawCustomTitle
                : (string)__('messages.not_found_404');
            $customContent = ($rawCustomContent !== '' && $rawCustomContent !== 'admin.login.not_found_desc' && $rawCustomContent !== 'admin.login.not_found_title')
                ? $rawCustomContent
                : (string)__('errors.not_found_404_subtitle');

            $pageHtml = $view->render('errors/404', [
                'pageTitle' => $customTitle,
                'pageContent' => $customContent,
            ], null);
        }

        $response = new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8']);
        $response->getBody()->write($pageHtml);
        return $response;
    }

    public function problemResponse(int $status, string $title, string $detail, string $instance, array $headers = []): Psr7Response
    {
        $payload = json_encode([
            'type' => 'https://www.rfc-editor.org/rfc/rfc9110.html#status.' . $status,
            'title' => $title,
            'status' => $status,
            'detail' => $detail,
            'instance' => $instance,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $headers['Content-Type'] = 'application/problem+json; charset=UTF-8';
        return new Psr7Response($status, $headers, $payload);
    }
}
