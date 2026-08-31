<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\SystemMetricsProviderInterface;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\TemplateEngine;

class AdminSystemController extends ApiController
{
    private TemplateEngine $view;
    private Translator $translator;
    private SystemMetricsProviderInterface $metricsProvider;

    public function __construct(
        ?TemplateEngine $view = null,
        ?Translator $translator = null,
        ?SystemMetricsProviderInterface $metricsProvider = null
    ) {
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->metricsProvider = $metricsProvider ?? app(SystemMetricsProviderInterface::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $accept = $request->getHeaderLine('Accept');
        $metrics = $this->metricsProvider->getMetrics();

        if (str_contains($accept, 'application/json')) {
            return $this->jsonResponse($metrics);
        }

        $html = $this->view->render('admin/system/index', [
            'pageTitle' => $this->translator->trans('admin.modules.system.title'),
            'activeRoute' => 'system',
            'metrics' => $metrics,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
