<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Queue\QueueAdminService;
use App\Domain\Entities\FailedJob;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Table\TableBuilder;

class AdminQueueController extends AbstractAdminController
{
    public function __construct(
        private readonly QueueAdminService $queueService,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $accept = $request->getHeaderLine('Accept');
        if (str_contains($accept, 'application/json')) {
            return $this->stats($request);
        }

        $failedJobs = $this->queueService->getRecentFailedJobs(50);
        $stats = $this->queueService->getStats();

        $retryLabel = htmlspecialchars($this->trans('admin.modules.queue.retry'), ENT_QUOTES, 'UTF-8');
        $deleteLabel = htmlspecialchars($this->trans('admin.common.delete'), ENT_QUOTES, 'UTF-8');
        $confirmRetry = htmlspecialchars($this->trans('admin.modules.queue.confirm_retry'), ENT_QUOTES, 'UTF-8');
        $confirmDelete = htmlspecialchars($this->trans('admin.common.delete'), ENT_QUOTES, 'UTF-8');

        $tableBuilder = TableBuilder::create()
            ->addStatCard($this->trans('admin.modules.queue.queue_driver'), (string)$stats['queue_driver'], 'fa-server', 'brand')
            ->addStatCard($this->trans('admin.modules.queue.pending_jobs'), (int)$stats['pending_jobs_count'], 'fa-hourglass-half', 'emerald')
            ->addStatCard($this->trans('admin.modules.queue.failed_jobs'), (int)$stats['failed_jobs_count'], 'fa-circle-xmark', 'rose')
            ->addColumn('id', $this->trans('admin.common.id'), null, 'left')
            ->addColumn('queue', $this->trans('admin.modules.queue.queue_name'), function ($val) {
                return "<span class='font-mono text-xs text-brand-400 font-bold'>" . htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8') . "</span>";
            })
            ->addColumn('payload', $this->trans('admin.modules.queue.payload'), function ($val) {
                $snippet = mb_strimwidth((string)$val, 0, 80, '...');
                return "<span class='font-mono text-xs text-dark-muted'>" . htmlspecialchars($snippet, ENT_QUOTES, 'UTF-8') . "</span>";
            })
            ->addColumn('failed_at', $this->trans('admin.modules.queue.failed_at'), function ($val) {
                return "<span class='font-mono text-xs text-dark-muted'>" . htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8') . "</span>";
            }, 'center')
            ->addColumn('actions', $this->trans('admin.common.actions'), function ($val, $row) use ($retryLabel, $deleteLabel, $confirmRetry, $confirmDelete) {
                $retryUrl = route('admin.queue.retry', ['id' => $row['id']]);
                $delUrl = route('admin.queue.delete', ['id' => $row['id']]);
                $viewUrl = route('admin.queue.view', ['id' => $row['id']]);
                $viewLabel = htmlspecialchars($this->trans('admin.common.view'), ENT_QUOTES, 'UTF-8');

                return "<div class='flex justify-end items-center gap-2'>
                    <a href='{$viewUrl}' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-600/20 hover:bg-slate-600 text-slate-300 hover:text-white transition-all'>{$viewLabel}</a>
                    <form action='{$retryUrl}' method='POST' class='inline' data-confirm='{$confirmRetry}' " . confirmation_dataset($retryUrl) . ">" . csrf_field() . "
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-600/20 hover:bg-brand-600 text-brand-400 hover:text-white transition-all'>{$retryLabel}</button>
                    </form>
                    <form action='{$delUrl}' method='POST' class='inline' data-confirm='{$confirmDelete}' " . confirmation_dataset($delUrl, 'DELETE') . ">" . csrf_field() . "
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white transition-all'>{$deleteLabel}</button>
                    </form>
                </div>";
            }, 'right')
            ->enableBulkActions(route('admin.queue.bulk'), [
                'retry' => ['label' => $this->trans('admin.modules.queue.retry'), 'icon' => 'fa-rotate', 'color' => 'brand', 'confirm' => true],
                'delete' => ['label' => $this->trans('admin.common.delete'), 'icon' => 'fa-trash', 'color' => 'rose', 'confirm' => true],
            ]);

        foreach ($failedJobs as $job) {
            if ($job instanceof FailedJob) {
                $tableBuilder->addRow([
                    'id' => $job->id,
                    'queue' => $job->queue,
                    'payload' => $job->payload,
                    'failed_at' => $job->failed_at,
                ]);
            }
        }

        return $this->render('admin/queue/index', [
            'pageTitle' => $this->trans('admin.modules.queue.title'),
            'activeRoute' => 'queue',
            'tableHtml' => $tableBuilder->render(),
            'thresholdExceeded' => (bool)$stats['threshold_exceeded'],
        ]);
    }

    public function view(Psr7Request $request, int $id): Psr7Response
    {
        $job = $this->queueService->getFailedJob($id);
        if (!$job instanceof FailedJob) {
            return $this->render('errors/404', ['message' => $this->trans('messages.not_found')], 404);
        }
        $payload = json_decode($job->payload, true);
        return $this->render('admin/queue/view', [
            'pageTitle' => $this->trans('admin.modules.queue.details'),
            'activeRoute' => 'queue',
            'job' => $job,
            'formattedPayload' => json_encode(is_array($payload) ? $payload : $job->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        ]);
    }

    public function stats(Psr7Request $request): Psr7Response
    {
        $stats = $this->queueService->getStats();

        return $this->json([
            'success' => true,
            'data' => [
                'queue' => $stats['queue'],
                'failed_jobs_count' => $stats['failed_jobs_count'],
                'status' => $stats['status'],
            ],
            'queue' => $stats['queue'],
            'failed_jobs_count' => $stats['failed_jobs_count'],
            'status' => $stats['status'],
        ]);
    }

    public function retry(Psr7Request $request, int $id): Psr7Response
    {
        $this->queueService->retry($id);
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.queue'));
    }

    public function delete(Psr7Request $request, int $id): Psr7Response
    {
        $this->queueService->delete($id);
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.queue'));
    }

    public function purge(Psr7Request $request): Psr7Response
    {
        $this->queueService->purge();
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.queue'));
    }

    public function bulkAction(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $this->queueService->bulk((string)($body['bulk_action'] ?? ''), (array)($body['selected_ids'] ?? []));
        $this->flashSuccess($this->trans('admin.common.success'));
        return $this->redirect(route('admin.queue'));
    }
}
