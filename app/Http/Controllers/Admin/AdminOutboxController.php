<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Outbox\OutboxCommandService;
use App\Application\Admin\Outbox\OutboxQueryService;
use App\Domain\Entities\OutboxMessage;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Table\TableBuilder;

class AdminOutboxController extends AbstractAdminController
{
    public function __construct(
        private readonly OutboxCommandService $commands,
        private readonly OutboxQueryService $queries,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $messages = $this->queries->getMessages(100);
        $stats = $this->queries->getStats($messages);

        $retryLabel = sanitize($this->trans('admin.modules.outbox.retry'));
        $confirmRetry = sanitize($this->trans('admin.modules.outbox.confirm_retry'));

        $tableBuilder = TableBuilder::create()
            ->addStatCard($this->trans('admin.modules.outbox.stat_total'), $stats['total'], 'fa-paper-plane', 'brand')
            ->addStatCard($this->trans('admin.modules.outbox.stat_processed'), $stats['processed'], 'fa-circle-check', 'emerald')
            ->addStatCard($this->trans('admin.modules.outbox.stat_pending'), $stats['pending'], 'fa-hourglass-half', 'amber')
            ->addStatCard($this->trans('admin.modules.outbox.stat_dead_letter'), $stats['dead_letter'], 'fa-triangle-exclamation', 'rose')
            ->addColumn('id', $this->trans('admin.common.id'), null, 'left')
            ->addColumn('event_type', $this->trans('admin.modules.outbox.event_type'), function ($val) {
                return "<span class='font-mono text-xs text-brand-400 bg-brand-600/15 px-2.5 py-1 rounded border border-brand-600/30 font-bold'>" . sanitize((string)$val) . "</span>";
            })
            ->addColumn('aggregate_type', $this->trans('admin.modules.outbox.aggregate_type'), function ($val) {
                return "<span class='text-dark-muted text-xs'>" . sanitize((string)$val) . "</span>";
            })
            ->addColumn('aggregate_id', $this->trans('admin.modules.outbox.aggregate_id'), function ($val) {
                return "<span class='font-mono text-xs text-white'>" . sanitize((string)$val) . "</span>";
            }, 'center')
            ->addColumn('processed', $this->trans('admin.modules.outbox.processed'), function ($val) {
                $isProcessed = (bool)$val;
                $class = $isProcessed ? 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30' : 'bg-amber-500/15 text-amber-400 border-amber-500/30';
                $label = $isProcessed ? __('admin.common.yes') : __('admin.common.no');
                return "<span class='inline-flex items-center px-2.5 py-1 rounded text-xs font-semibold border {$class}'>" . sanitize((string)$label) . "</span>";
            }, 'center')
            ->addColumn('occurred_on', $this->trans('admin.modules.outbox.occurred_on'), function ($val) {
                return "<span class='text-dark-muted text-xs font-mono'>" . sanitize((string)$val) . "</span>";
            }, 'center')
            ->addColumn('actions', $this->trans('admin.common.actions'), function ($val, $row) use ($retryLabel, $confirmRetry) {
                $retryUrl = route('admin.outbox.retry', ['id' => $row['id']]);

                return "<div class='flex items-center justify-end gap-2'>
                    <form action='{$retryUrl}' method='POST' class='inline' data-confirm='{$confirmRetry}' " . confirmation_dataset($retryUrl) . ">" . csrf_field() . "
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-600/20 hover:bg-brand-600 text-brand-400 hover:text-white transition-all'>{$retryLabel}</button>
                    </form>
                </div>";
            }, 'right');

        $eventAggregateLabel = $this->trans('admin.modules.outbox.event_type');
        foreach ($messages as $m) {
            if ($m instanceof OutboxMessage) {
                $tableBuilder->addRow([
                    'id' => $m->id,
                    'event_type' => $m->event_name !== '' ? $m->event_name : $m->event_type,
                    'aggregate_type' => $eventAggregateLabel,
                    'aggregate_id' => (string)$m->id,
                    'processed' => !empty($m->processed_at),
                    'occurred_on' => $m->created_at,
                ]);
            }
        }

        return $this->render('admin/outbox/index', [
            'pageTitle' => $this->trans('admin.modules.outbox.title'),
            'activeRoute' => 'outbox',
            'tableHtml' => $tableBuilder->render(),
        ]);
    }

    public function deadLetter(Psr7Request $request): Psr7Response
    {
        $messages = $this->queries->getDeadLetterMessages(100);
        $stats = $this->queries->getStats($this->queries->getMessages(100));

        $retryLabel = sanitize($this->trans('admin.modules.outbox.retry'));
        $deleteLabel = sanitize($this->trans('admin.common.delete'));
        $confirmRetry = sanitize($this->trans('admin.modules.outbox.confirm_retry'));
        $confirmDelete = sanitize($this->trans('admin.common.confirm_delete'));

        $tableBuilder = TableBuilder::create()
            ->addStatCard($this->trans('admin.modules.outbox.stat_dead_letter'), count($messages), 'fa-triangle-exclamation', 'rose')
            ->addStatCard($this->trans('admin.modules.outbox.stat_total'), $stats['total'], 'fa-paper-plane', 'brand')
            ->addColumn('id', $this->trans('admin.common.id'), null, 'left')
            ->addColumn('event_type', $this->trans('admin.modules.outbox.event_type'), function ($val) {
                return "<span class='font-mono text-xs text-rose-400 bg-rose-600/15 px-2.5 py-1 rounded border border-rose-600/30 font-bold'>" . sanitize((string)$val) . "</span>";
            })
            ->addColumn('attempts', $this->trans('admin.modules.outbox.attempts'), function ($val) {
                return "<span class='font-mono text-xs text-amber-400 font-semibold'>" . sanitize((string)$val) . "</span>";
            }, 'center')
            ->addColumn('last_error', $this->trans('admin.modules.outbox.last_error'), function ($val) {
                return "<span class='text-xs text-dark-muted font-mono max-w-xs truncate block' title='" . sanitize((string)$val) . "'>" . sanitize((string)$val) . "</span>";
            })
            ->addColumn('occurred_on', $this->trans('admin.modules.outbox.occurred_on'), function ($val) {
                return "<span class='text-dark-muted text-xs font-mono'>" . sanitize((string)$val) . "</span>";
            }, 'center')
            ->addColumn('actions', $this->trans('admin.common.actions'), function ($val, $row) use ($retryLabel, $deleteLabel, $confirmRetry, $confirmDelete) {
                $retryUrl = route('admin.outbox.dead_letter.retry', ['id' => $row['id']]);
                $deleteUrl = route('admin.outbox.dead_letter.delete', ['id' => $row['id']]);

                return "<div class='flex items-center justify-end gap-2'>
                    <form action='{$retryUrl}' method='POST' class='inline' data-confirm='{$confirmRetry}' " . confirmation_dataset($retryUrl) . ">" . csrf_field() . "
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-600/20 hover:bg-brand-600 text-brand-400 hover:text-white transition-all'>{$retryLabel}</button>
                    </form>
                    <form action='{$deleteUrl}' method='POST' class='inline' data-confirm='{$confirmDelete}' " . confirmation_dataset($deleteUrl, 'DELETE') . ">" . csrf_field() . "<input type='hidden' name='_method' value='DELETE'>
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white transition-all'>{$deleteLabel}</button>
                    </form>
                </div>";
            }, 'right');

        foreach ($messages as $m) {
            if ($m instanceof OutboxMessage) {
                $tableBuilder->addRow([
                    'id' => $m->id,
                    'event_type' => $m->event_name !== '' ? $m->event_name : $m->event_type,
                    'attempts' => $m->attempts,
                    'last_error' => $m->error ?? '-',
                    'occurred_on' => $m->created_at,
                ]);
            }
        }

        return $this->render('admin/outbox/dead-letter', [
            'pageTitle' => $this->trans('admin.modules.outbox.dead_letter_title'),
            'activeRoute' => 'outbox',
            'tableHtml' => $tableBuilder->render(),
            'totalDeadLetter' => count($messages),
        ]);
    }

    public function retryDeadLetter(Psr7Request $request, int $id): Psr7Response
    {
        $this->commands->retry($id);
        $this->flashSuccess($this->trans('admin.modules.outbox.message_retried'));

        return $this->redirect(route('admin.outbox.dead_letter'));
    }

    public function retryAllDeadLetter(Psr7Request $request): Psr7Response
    {
        $count = $this->commands->retryAllDeadLetter();
        $this->flashSuccess($this->trans('admin.modules.outbox.messages_retried_count', ['count' => $count]));

        return $this->redirect(route('admin.outbox.dead_letter'));
    }

    public function deleteDeadLetter(Psr7Request $request, int $id): Psr7Response
    {
        $this->commands->delete($id);
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.outbox.dead_letter'));
    }

    public function retry(Psr7Request $request, int $id): Psr7Response
    {
        $this->commands->retry($id);
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.outbox'));
    }

    public function purge(Psr7Request $request): Psr7Response
    {
        $this->commands->purge();
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.outbox'));
    }
}
