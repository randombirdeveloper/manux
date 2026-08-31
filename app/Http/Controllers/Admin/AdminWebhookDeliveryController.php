<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\SystemSetting;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminWebhookDeliveryController
{
    private EntityStoreInterface $em;
    private TemplateEngine $view;
    private Translator $translator;

    public function __construct(?EntityStoreInterface $em = null, ?TemplateEngine $view = null, ?Translator $translator = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $settings = $this->em->findBy(SystemSetting::class);
        $deliveries = [];
        foreach ($settings as $s) {
            if (str_starts_with((string)$s->key_name, 'wh_deliv_')) {
                $decoded = json_decode((string)$s->value_text, true);
                if (is_array($decoded)) {
                    $deliveries[] = array_merge(['id' => $s->key_name], $decoded);
                }
            }
        }

        $tableBuilder = TableBuilder::create()
            ->addColumn('id', $this->translator->trans('admin.common.id'), null, 'left')
            ->addColumn('target_url', $this->translator->trans('admin.modules.webhook_deliveries.target_url'), function($val) {
                return "<span class='font-mono text-xs text-dark-muted'>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('event', $this->translator->trans('admin.modules.webhook_deliveries.event'), function($val) {
                return "<span class='font-mono text-xs text-brand-400 bg-brand-600/15 px-2 py-0.5 rounded border border-brand-600/30 font-bold'>" . htmlspecialchars((string)$val) . "</span>";
            }, 'center')
            ->addColumn('status_code', $this->translator->trans('admin.modules.webhook_deliveries.status_code'), function($val) {
                $code = (int)$val;
                $class = ($code >= 200 && $code < 300) ? 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30' : 'bg-rose-500/15 text-rose-400 border-rose-500/30';
                return "<span class='inline-flex items-center px-2.5 py-1 rounded text-xs font-mono font-bold border {$class}'>" . $code . "</span>";
            }, 'center')
            ->addColumn('duration_ms', $this->translator->trans('admin.modules.webhook_deliveries.duration_ms'), function($val) {
                return "<span class='font-mono text-xs text-dark-muted'>" . htmlspecialchars((string)$val) . " ms</span>";
            }, 'center')
            ->addColumn('delivered_at', $this->translator->trans('admin.modules.webhook_deliveries.delivered_at'), function($val) {
                return "<span class='text-dark-muted text-xs font-mono'>" . htmlspecialchars((string)$val) . "</span>";
            }, 'center');

        foreach ($deliveries as $d) {
            $tableBuilder->addRow([
                'id' => $d['id'],
                'target_url' => $d['target_url'] ?? '',
                'event' => $d['event'] ?? '',
                'status_code' => $d['status_code'] ?? 200,
                'duration_ms' => $d['duration_ms'] ?? 0,
                'delivered_at' => $d['delivered_at'] ?? '',
            ]);
        }

        $html = $this->view->render('admin/webhook-deliveries/index', [
            'pageTitle' => $this->translator->trans('admin.modules.webhook_deliveries.title'),
            'activeRoute' => 'webhooks',
            'tableHtml' => $tableBuilder->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
