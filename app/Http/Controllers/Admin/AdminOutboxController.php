<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\OutboxMessage;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminOutboxController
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
        $messages = $this->em->findBy(OutboxMessage::class, [], ['id' => 'DESC'], 100);

        $retryLabel = htmlspecialchars($this->translator->trans('admin.modules.outbox.retry'));
        $confirmRetry = htmlspecialchars($this->translator->trans('admin.modules.outbox.confirm_retry'));

        $totalOutbox = count($messages);
        $processedOutbox = count(array_filter($messages, fn($m) => !empty($m->processed_at)));
        $pendingOutbox = $totalOutbox - $processedOutbox;

        $tableBuilder = TableBuilder::create()
            ->addStatCard('Outbox Kuyruk İletileri', $totalOutbox, 'fa-paper-plane', 'brand')
            ->addStatCard('İşlenen Gönderimler', $processedOutbox, 'fa-circle-check', 'emerald')
            ->addStatCard('Bekleyen İletiler', $pendingOutbox, 'fa-hourglass-half', 'amber')
            ->addColumn('id', $this->translator->trans('admin.common.id'), null, 'left')
            ->addColumn('event_type', $this->translator->trans('admin.modules.outbox.event_type'), function($val) {
                return "<span class='font-mono text-xs text-brand-400 bg-brand-600/15 px-2.5 py-1 rounded border border-brand-600/30 font-bold'>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('aggregate_type', $this->translator->trans('admin.modules.outbox.aggregate_type'), function($val) {
                return "<span class='text-dark-muted text-xs'>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('aggregate_id', $this->translator->trans('admin.modules.outbox.aggregate_id'), function($val) {
                return "<span class='font-mono text-xs text-white'>" . htmlspecialchars((string)$val) . "</span>";
            }, 'center')
            ->addColumn('processed', $this->translator->trans('admin.modules.outbox.processed'), function($val) {
                $isProcessed = (bool)$val;
                $class = $isProcessed ? 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30' : 'bg-amber-500/15 text-amber-400 border-amber-500/30';
                $label = $isProcessed ? __('admin.common.yes') : __('admin.common.no');
                return "<span class='inline-flex items-center px-2.5 py-1 rounded text-xs font-semibold border {$class}'>" . htmlspecialchars((string)$label) . "</span>";
            }, 'center')
            ->addColumn('occurred_on', $this->translator->trans('admin.modules.outbox.occurred_on'), function($val) {
                return "<span class='text-dark-muted text-xs font-mono'>" . htmlspecialchars((string)$val) . "</span>";
            }, 'center')
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function($val, $row) use ($retryLabel, $confirmRetry) {
                $retryUrl = route('admin.outbox.retry', ['id' => $row['id']]);

                return "<div class='flex items-center justify-end gap-2'>
                    <form action='{$retryUrl}' method='POST' class='inline' data-confirm='{$confirmRetry}' " . confirmation_dataset($retryUrl) . ">
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-600/20 hover:bg-brand-600 text-brand-400 hover:text-white transition-all'>{$retryLabel}</button>
                    </form>
                </div>";
            }, 'right');

        foreach ($messages as $m) {
            $tableBuilder->addRow([
                'id' => $m->id,
                'event_type' => $m->event_name !== '' ? $m->event_name : $m->event_type,
                'aggregate_type' => 'Event',
                'aggregate_id' => (string)$m->id,
                'processed' => !empty($m->processed_at),
                'occurred_on' => $m->created_at,
            ]);
        }

        $html = $this->view->render('admin/outbox/index', [
            'pageTitle' => $this->translator->trans('admin.modules.outbox.title'),
            'activeRoute' => 'outbox',
            'tableHtml' => $tableBuilder->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function retry(Psr7Request $request, int $id): Psr7Response
    {
        $message = $this->em->find(OutboxMessage::class, $id);
        if ($message instanceof OutboxMessage) {
            $message->processed_at = null;
            $this->em->persist($message);
            $this->em->flush();
        }

        return new Psr7Response(302, ['Location' => route('admin.outbox')], '');
    }

    public function purge(Psr7Request $request): Psr7Response
    {
        $all = $this->em->findBy(OutboxMessage::class);
        foreach ($all as $msg) {
            if ($msg instanceof OutboxMessage && !empty($msg->processed_at)) {
                $this->em->delete($msg);
            }
        }
        $this->em->flush();

        return new Psr7Response(302, ['Location' => route('admin.outbox')], '');
    }
}
