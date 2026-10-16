<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Webhooks\WebhookDeliveryQueryService;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Table\TableBuilder;

class AdminWebhookDeliveryController extends AbstractAdminController
{
    public function __construct(
        private readonly WebhookDeliveryQueryService $queryService,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $deliveries = $this->queryService->getDeliveries();

        $tableBuilder = TableBuilder::create()
            ->addColumn('id', $this->trans('admin.common.id'), null, 'left')
            ->addColumn('target_url', $this->trans('admin.modules.webhook_deliveries.target_url'), function ($val) {
                return \App\View\UI\TableCellRenderer::muted((string)$val, true);
            })
            ->addColumn('event', $this->trans('admin.modules.webhook_deliveries.event'), function ($val) {
                return \App\View\UI\TableCellRenderer::badge((string)$val, 'brand');
            }, 'center')
            ->addColumn('status_code', $this->trans('admin.modules.webhook_deliveries.status_code'), function ($val) {
                $code = (int)$val;
                $variant = ($code >= 200 && $code < 300) ? 'emerald' : 'danger';
                return \App\View\UI\TableCellRenderer::badge((string)$code, $variant);
            }, 'center')
            ->addColumn('duration_ms', $this->trans('admin.modules.webhook_deliveries.duration_ms'), function ($val) {
                return \App\View\UI\TableCellRenderer::muted((string)$val . ' ms', true);
            }, 'center')
            ->addColumn('delivered_at', $this->trans('admin.modules.webhook_deliveries.delivered_at'), function ($val) {
                return \App\View\UI\TableCellRenderer::muted((string)$val, true);
            }, 'center');

        foreach ($deliveries as $d) {
            if (is_array($d)) {
                $tableBuilder->addRow([
                    'id' => $d['id'] ?? '',
                    'target_url' => $d['target_url'] ?? '',
                    'event' => $d['event'] ?? '',
                    'status_code' => $d['status_code'] ?? 200,
                    'duration_ms' => $d['duration_ms'] ?? 0,
                    'delivered_at' => $d['delivered_at'] ?? '',
                ]);
            }
        }

        return $this->render('admin/webhook-deliveries/index', [
            'pageTitle' => $this->trans('admin.modules.webhook_deliveries.title'),
            'activeRoute' => 'webhook_deliveries',
            'tableHtml' => $tableBuilder->render(),
        ]);
    }
}
