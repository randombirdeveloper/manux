<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Webhooks\WebhookCommandService;
use App\Application\Admin\Webhooks\WebhookQueryService;
use App\Domain\Entities\Webhook;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Table\TableBuilder;

class AdminWebhookController extends AbstractAdminController
{
    public function __construct(
        private readonly WebhookCommandService $commands,
        private readonly WebhookQueryService $queries,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $webhooks = $this->queries->getAllWebhooks();

        $editLabel = sanitize($this->trans('admin.common.edit'));
        $deleteLabel = sanitize($this->trans('admin.common.delete'));
        $testLabel = sanitize($this->trans('admin.modules.webhooks.test_webhook'));
        $confirmDel = sanitize($this->trans('admin.modules.webhooks.confirm_delete'));

        $totalWebhooks = count($webhooks);
        $activeWebhooks = count(array_filter($webhooks, fn ($w) => $w instanceof Webhook && $w->isActive()));
        $inactiveWebhooks = $totalWebhooks - $activeWebhooks;

        $tableBuilder = TableBuilder::create()
            ->enableBulkActions(route('admin.webhooks.bulk'))
            ->addStatCard($this->trans('admin.modules.webhooks.stat_total'), $totalWebhooks, 'fa-network-wired', 'brand')
            ->addStatCard($this->trans('admin.modules.webhooks.stat_active'), $activeWebhooks, 'fa-satellite-dish', 'emerald')
            ->addStatCard($this->trans('admin.modules.webhooks.stat_inactive'), $inactiveWebhooks, 'fa-pause-circle', 'amber')
            ->addColumn('id', $this->trans('admin.common.id'), null, 'left')
            ->addColumn('event', $this->trans('admin.modules.webhooks.events'), function ($val) {
                return "<span class='font-mono text-xs text-brand-400 bg-brand-600/15 px-2.5 py-1 rounded border border-brand-600/30 font-bold'>" . sanitize((string)$val) . "</span>";
            })
            ->addColumn('target_url', $this->trans('admin.modules.webhooks.target_url'), function ($val) {
                return "<span class='text-dark-muted font-mono text-xs'>" . sanitize((string)$val) . "</span>";
            })
            ->addColumn('status', $this->trans('admin.common.status'), function ($val) {
                $isActive = \App\Domain\Enums\WebhookStatus::fromValue($val) === \App\Domain\Enums\WebhookStatus::ACTIVE;
                $class = $isActive ? 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30' : 'bg-rose-500/15 text-rose-400 border-rose-500/30';
                $label = $isActive ? __('admin.common.active') : __('admin.common.inactive');
                return "<span class='inline-flex items-center px-2.5 py-1 rounded text-xs font-semibold border {$class}'>" . sanitize((string)$label) . "</span>";
            }, 'center')
            ->addColumn('actions', $this->trans('admin.common.actions'), function ($val, $row) use ($editLabel, $deleteLabel, $testLabel, $confirmDel) {
                $editUrl = route('admin.webhooks.edit', ['id' => $row['id']]);
                $delUrl = route('admin.webhooks.delete', ['id' => $row['id']]);
                $testUrl = route('admin.webhooks.test', ['id' => $row['id']]);

                return "<div class='flex items-center justify-end gap-2'>
                    <form action='{$testUrl}' method='POST' class='inline'>" . csrf_field() . "
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-600/20 hover:bg-emerald-600 text-emerald-400 hover:text-white transition-all'>{$testLabel}</button>
                    </form>
                    <a href='{$editUrl}' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-600 hover:bg-brand-700 text-white transition-all shadow-sm shadow-brand-600/30 inline-flex items-center gap-1.5 no-underline'>
                        <i class='fa-solid fa-pen-to-square text-[11px]'></i>
                        <span>{$editLabel}</span>
                    </a>
                    <form action='{$delUrl}' method='POST' class='inline' data-confirm='{$confirmDel}' " . confirmation_dataset($delUrl, 'DELETE') . ">" . csrf_field() . "
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white transition-all'>{$deleteLabel}</button>
                    </form>
                </div>";
            }, 'right');

        foreach ($webhooks as $w) {
            if ($w instanceof Webhook) {
                $tableBuilder->addRow([
                    'id' => $w->id,
                    'event' => $w->event,
                    'target_url' => $w->target_url,
                    'status' => $w->status,
                ]);
            }
        }

        return $this->render('admin/webhooks/index', [
            'pageTitle' => $this->trans('admin.modules.webhooks.title'),
            'activeRoute' => 'webhooks',
            'tableHtml' => $tableBuilder->render(),
        ]);
    }

    public function add(Psr7Request $request): Psr7Response
    {
        return $this->render('admin/webhooks/add', [
            'pageTitle' => $this->trans('admin.modules.webhooks.create_webhook'),
            'activeRoute' => 'webhooks',
        ]);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $targetUrl = trim((string)($body['target_url'] ?? ''));

        if ($targetUrl !== '') {
            $name = trim((string)($body['name'] ?? ($body['event'] ?? 'Webhook')));
            $secret = trim((string)($body['secret'] ?? ''));
            if ($secret === '') {
                $secret = bin2hex(random_bytes(16));
            }
            $events = is_array($body['events'] ?? null) ? $body['events'] : (isset($body['event']) ? [(string)$body['event']] : ['*']);
            $isActive = !empty($body['is_active']);

            $this->commands->createWebhook($name, $targetUrl, $secret, $events, $isActive);
            $this->flashSuccess($this->trans('admin.common.success'));
        }

        return $this->redirect(route('admin.webhooks'));
    }

    public function edit(Psr7Request $request, int $id): Psr7Response
    {
        $webhook = $this->queries->getWebhook($id);
        if ($webhook === null) {
            return $this->redirect(route('admin.webhooks'));
        }

        return $this->render('admin/webhooks/edit', [
            'pageTitle' => $this->trans('admin.modules.webhooks.edit_webhook'),
            'activeRoute' => 'webhooks',
            'webhook' => $webhook,
        ]);
    }

    public function update(Psr7Request $request, int $id): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $webhook = $this->commands->updateWebhook($id, $body);
        if ($webhook !== null) {
            $this->flashSuccess($this->trans('admin.common.success'));
        }

        return $this->redirect(route('admin.webhooks'));
    }

    public function destroy(Psr7Request $request, int $id): Psr7Response
    {
        $this->commands->deleteWebhook($id);
        $this->flashSuccess($this->trans('admin.common.success'));
        return $this->redirect(route('admin.webhooks'));
    }

    public function test(Psr7Request $request, int $id): Psr7Response
    {
        $this->commands->dispatchTest($id);
        $this->flashSuccess($this->trans('admin.modules.webhooks.test_success'));
        return $this->redirect(route('admin.webhooks'));
    }

    public function bulkAction(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $action = (string)($body['bulk_action'] ?? '');
        $ids = (array)($body['selected_ids'] ?? []);

        $this->commands->bulkAction($action, $ids);
        return $this->redirect(route('admin.webhooks'));
    }
}
