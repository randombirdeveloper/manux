<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Webhook;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Table\TableBuilder;
use App\View\TemplateEngine;
use App\Webhooks\WebhookDispatcher;

class AdminWebhookController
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
        $webhooks = $this->em->findBy(Webhook::class, [], ['id' => 'DESC']);

        $editLabel = htmlspecialchars($this->translator->trans('admin.common.edit'));
        $deleteLabel = htmlspecialchars($this->translator->trans('admin.common.delete'));
        $testLabel = htmlspecialchars($this->translator->trans('admin.modules.webhooks.test_webhook'));
        $confirmDel = htmlspecialchars($this->translator->trans('admin.modules.webhooks.confirm_delete'));

        $totalWebhooks = count($webhooks);
        $activeWebhooks = count(array_filter($webhooks, fn($w) => ($w->status ?? '') === 'active'));
        $inactiveWebhooks = $totalWebhooks - $activeWebhooks;

        $tableBuilder = TableBuilder::create()
            ->enableBulkActions(route('admin.webhooks.bulk'))
            ->addStatCard('Tanımlı Webhook', $totalWebhooks, 'fa-network-wired', 'brand')
            ->addStatCard('Aktif Dinleyiciler', $activeWebhooks, 'fa-satellite-dish', 'emerald')
            ->addStatCard('Devre Dışı', $inactiveWebhooks, 'fa-pause-circle', 'amber')
            ->addColumn('id', $this->translator->trans('admin.common.id'), null, 'left')
            ->addColumn('event', $this->translator->trans('admin.modules.webhooks.events'), function($val) {
                return "<span class='font-mono text-xs text-brand-400 bg-brand-600/15 px-2.5 py-1 rounded border border-brand-600/30 font-bold'>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('target_url', $this->translator->trans('admin.modules.webhooks.target_url'), function($val) {
                return "<span class='text-dark-muted font-mono text-xs'>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('status', $this->translator->trans('admin.common.status'), function($val) {
                $isActive = (string)$val === 'active';
                $class = $isActive ? 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30' : 'bg-rose-500/15 text-rose-400 border-rose-500/30';
                $label = $isActive ? __('admin.common.active') : __('admin.common.inactive');
                return "<span class='inline-flex items-center px-2.5 py-1 rounded text-xs font-semibold border {$class}'>" . htmlspecialchars((string)$label) . "</span>";
            }, 'center')
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function($val, $row) use ($editLabel, $deleteLabel, $testLabel, $confirmDel) {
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
            $tableBuilder->addRow([
                'id' => $w->id,
                'event' => $w->event,
                'target_url' => $w->target_url,
                'status' => $w->status,
            ]);
        }

        $html = $this->view->render('admin/webhooks/index', [
            'pageTitle' => $this->translator->trans('admin.modules.webhooks.title'),
            'activeRoute' => 'webhooks',
            'tableHtml' => $tableBuilder->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function add(Psr7Request $request): Psr7Response
    {
        $html = $this->view->render('admin/webhooks/add', [
            'pageTitle' => $this->translator->trans('admin.modules.webhooks.create_webhook'),
            'activeRoute' => 'webhooks',
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $targetUrl = trim((string)($body['target_url'] ?? ''));
        $event = trim((string)($body['event'] ?? 'thread.created'));

        if ($targetUrl !== '') {
            $webhook = new Webhook();
            $webhook->target_url = $targetUrl;
            $webhook->event = $event;
            $webhook->secret = trim((string)($body['secret'] ?? bin2hex(random_bytes(16))));
            $webhook->status = !empty($body['is_active']) ? 'active' : 'inactive';

            $this->em->persist($webhook);
            $this->em->flush();
        }

        return new Psr7Response(302, ['Location' => route('admin.webhooks')], '');
    }

    public function edit(Psr7Request $request, int $id): Psr7Response
    {
        $webhook = $this->em->find(Webhook::class, $id);
        if (!$webhook instanceof Webhook) {
            return new Psr7Response(302, ['Location' => route('admin.webhooks')], '');
        }

        $html = $this->view->render('admin/webhooks/edit', [
            'pageTitle' => $this->translator->trans('admin.modules.webhooks.edit_webhook'),
            'activeRoute' => 'webhooks',
            'webhook' => $webhook,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function update(Psr7Request $request, int $id): Psr7Response
    {
        $webhook = $this->em->find(Webhook::class, $id);
        if ($webhook instanceof Webhook) {
            $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
            $targetUrl = trim((string)($body['target_url'] ?? ''));

            if ($targetUrl !== '') {
                $webhook->target_url = $targetUrl;
                $webhook->event = trim((string)($body['event'] ?? 'thread.created'));
                $secret = trim((string)($body['secret'] ?? ''));
                if ($secret !== '') {
                    $webhook->secret = $secret;
                }
                $webhook->status = !empty($body['is_active']) ? 'active' : 'inactive';

                $this->em->persist($webhook);
                $this->em->flush();
            }
        }

        return new Psr7Response(302, ['Location' => route('admin.webhooks')], '');
    }

    public function destroy(Psr7Request $request, int $id): Psr7Response
    {
        $webhook = $this->em->find(Webhook::class, $id);
        if ($webhook instanceof Webhook) {
            $this->em->delete($webhook);
            $this->em->flush();
        }

        return new Psr7Response(302, ['Location' => route('admin.webhooks')], '');
    }

    public function test(Psr7Request $request, int $id): Psr7Response
    {
        $webhook = $this->em->find(Webhook::class, $id);
        if ($webhook instanceof Webhook) {
            $dispatcher = new WebhookDispatcher();
            $dispatcher->dispatch($webhook->target_url, [
                'event' => 'test.ping',
                'timestamp' => time(),
                'webhook_id' => $webhook->id,
            ], $webhook->secret);
        }

        return new Psr7Response(302, ['Location' => route('admin.webhooks')], '');
    }

    public function bulkAction(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $action = (string)($body['bulk_action'] ?? '');
        $ids = (array)($body['selected_ids'] ?? []);

        foreach ($ids as $rawId) {
            $webhook = $this->em->find(Webhook::class, (int)$rawId);
            if (!$webhook instanceof Webhook) {
                continue;
            }
            if ($action === 'activate') {
                $webhook->status = 'active';
                $this->em->persist($webhook);
            } elseif ($action === 'deactivate') {
                $webhook->status = 'inactive';
                $this->em->persist($webhook);
            } elseif ($action === 'trash' || $action === 'delete') {
                $this->em->delete($webhook);
            }
        }
        $this->em->flush();

        return new Psr7Response(302, ['Location' => route('admin.webhooks')], '');
    }
}
