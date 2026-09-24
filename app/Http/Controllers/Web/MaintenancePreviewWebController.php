<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Application\Contracts\MaintenanceManagerInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Services\ThemeResolutionService;
use App\View\TemplateEngine;

class MaintenancePreviewWebController
{
    public function __construct(
        private readonly MaintenanceManagerInterface $maintenanceManager,
        private readonly ThemeResolutionService $themeResolution,
        private readonly TemplateEngine $templateEngine
    ) {
    }

    public function show(Psr7Request $request): Psr7Response
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }

        $userId = (int)($_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? 0);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');

        $theme = $this->themeResolution->resolveTheme($tenantId, $userId > 0 ? $userId : null);
        $mode = $this->themeResolution->resolveMode($tenantId, $userId > 0 ? $userId : null);
        $accent = $this->themeResolution->resolveAccent($tenantId, $userId > 0 ? $userId : null);

        $config = $this->maintenanceManager->getMaintenanceConfig();

        $html = $this->templateEngine->render('maintenance/index', [
            'config' => $config,
            'theme' => $theme,
            'mode' => $mode,
            'accent' => $accent,
            'preview' => true,
        ], null);

        return new Psr7Response(200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ], $html);
    }
}
