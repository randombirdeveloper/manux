<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\View\TemplateEngine;
use App\View\Theme\StyleLoader;

class SwaggerUiController
{
    public function __construct(
        private readonly ?TemplateEngine $templateEngine = null
    ) {
    }

    public function index(Psr7Request $request): Psr7Response
    {
        if (!$this->isAuthorized($request)) {
            return new Psr7Response(401, ['Content-Type' => 'application/json; charset=utf-8'], (string)json_encode(['error' => __('errors.unauthorized')]));
        }

        $loader = StyleLoader::getInstance();
        $loader->clear()
            ->enqueue('swagger_ui_css')
            ->enqueue('swagger_ui_bundle_js')
            ->enqueue('swagger_ui_preset_js')
            ->enqueue('swagger_ui_init_js');

        $engine = $this->templateEngine ?? (function_exists('app') && app()->has(TemplateEngine::class) ? app(TemplateEngine::class) : new TemplateEngine());
        $html = $engine->render('docs/swagger', [
            'pageTitle' => __('openapi.swagger_title'),
            'specUrl' => route('docs.spec'),
            'currentLocale' => (string)($request->getAttribute('locale') ?? 'en'),
            'styleLoader' => $loader,
        ]);

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    public function spec(Psr7Request $request): Psr7Response
    {
        if (!$this->isAuthorized($request)) {
            return new Psr7Response(401, ['Content-Type' => 'application/json; charset=utf-8'], (string)json_encode(['error' => __('errors.unauthorized')]));
        }

        $yamlPath = \App\Core\FileLoader::path('docs.openapi');
        $content = file_exists($yamlPath) ? (string)file_get_contents($yamlPath) : '';

        return new Psr7Response(200, ['Content-Type' => 'text/yaml; charset=utf-8'], $content);
    }

    private function isAuthorized(Psr7Request $request): bool
    {
        if (PHP_SAPI === 'cli' && $request->getAttribute('enforce_auth') !== true) {
            return true;
        }
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }
        $userId = (int)($request->getAttribute('auth_user_id') ?? ($_SESSION['user_id'] ?? 0));
        return !empty($_SESSION['is_admin']) || \App\Security\SuperAdminGuard::isSuperAdmin($userId);
    }
}
