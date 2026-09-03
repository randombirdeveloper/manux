<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Dashboard\DashboardQueryService;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;

class AdminDashboardController extends AbstractAdminController
{
    public function __construct(
        private readonly DashboardQueryService $queryService,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function stats(Psr7Request $request): Psr7Response
    {
        return $this->json([
            'system' => defined('APP_NAME') ? APP_NAME : (getenv('APP_NAME') ?: 'Manux'),
            'version' => defined('APP_VERSION') ? APP_VERSION : (getenv('APP_VERSION') ?: '2.0.0-DDD'),
            'status' => 'healthy',
            'metrics' => $this->queryService->getMetrics(),
        ]);
    }
}
