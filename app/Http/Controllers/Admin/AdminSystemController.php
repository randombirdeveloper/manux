<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\SystemMetricsProviderInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;

class AdminSystemController extends AbstractAdminController
{
    public function __construct(
        private readonly SystemMetricsProviderInterface $metricsProvider,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $accept = $request->getHeaderLine('Accept');
        $metrics = $this->metricsProvider->getMetrics();

        if (str_contains($accept, 'application/json')) {
            return $this->json($metrics);
        }

        return $this->render('admin/system/index', [
            'pageTitle' => $this->trans('admin.modules.system.title'),
            'activeRoute' => 'system',
            'metrics' => $metrics,
        ]);
    }
}
