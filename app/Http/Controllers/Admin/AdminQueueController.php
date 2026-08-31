<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\FailedJobRepositoryInterface;
use App\Domain\Entities\FailedJob;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Queue\Worker;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminQueueController extends ApiController
{
    private FailedJobRepositoryInterface $failedJobs;
    private TemplateEngine $view;
    private Translator $translator;
    private ?Worker $worker;

    public function __construct(
        ?FailedJobRepositoryInterface $failedJobs = null,
        ?TemplateEngine $view = null,
        ?Translator $translator = null,
        ?Worker $worker = null
    ) {
        $this->failedJobs = $failedJobs ?? app(FailedJobRepositoryInterface::class);
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->worker = $worker;
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $accept = $request->getHeaderLine('Accept');
        if (str_contains($accept, 'application/json')) {
            return $this->stats($request);
        }

        $failedJobs = $this->failedJobs->findRecent(50);

        $retryLabel = htmlspecialchars($this->translator->trans('admin.modules.queue.retry'), ENT_QUOTES, 'UTF-8');
        $deleteLabel = htmlspecialchars($this->translator->trans('admin.common.delete'), ENT_QUOTES, 'UTF-8');
        $confirmRetry = htmlspecialchars($this->translator->trans('admin.modules.queue.confirm_retry'), ENT_QUOTES, 'UTF-8');
        $confirmDelete = htmlspecialchars($this->translator->trans('admin.common.delete'), ENT_QUOTES, 'UTF-8');

        $failedJobsCount = count($failedJobs);
        $queueStatus = $this->queueService->getStatus();
        $queueDriver = strtoupper((string)($queueStatus['driver'] ?? 'database'));
        $pendingJobsCount = (int)($queueStatus['pending_jobs'] ?? 0);

        $tableBuilder = TableBuilder::create()
            ->addStatCard('Kuyruk Sürücüsü', $queueDriver, 'fa-server', 'brand')
            ->addStatCard('Bekleyen İşler', $pendingJobsCount, 'fa-hourglass-half', 'emerald')
            ->addStatCard('Başarısız İşler (Failed)', $failedJobsCount, 'fa-circle-xmark', 'rose')
            ->addColumn('id', $this->translator->trans('admin.common.id'), null, 'left')
            ->addColumn('queue', $this->translator->trans('admin.modules.queue.queue_name'), function ($val) {
                return "<span class='font-mono text-xs text-brand-400 font-bold'>" . htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8') . "</span>";
            })
            ->addColumn('payload', $this->translator->trans('admin.modules.queue.payload'), function ($val) {
                $snippet = mb_strimwidth((string)$val, 0, 80, '...');
                return "<span class='font-mono text-xs text-dark-muted'>" . htmlspecialchars($snippet, ENT_QUOTES, 'UTF-8') . "</span>";
            })
            ->addColumn('failed_at', $this->translator->trans('admin.modules.queue.failed_at'), function ($val) {
                return "<span class='font-mono text-xs text-dark-muted'>" . htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8') . "</span>";
            }, 'center')
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function ($val, $row) use ($retryLabel, $deleteLabel, $confirmRetry, $confirmDelete) {
                $retryUrl = route('admin.queue.retry', ['id' => $row['id']]);
                $delUrl = route('admin.queue.delete', ['id' => $row['id']]);

                return "<div class='flex justify-end items-center gap-2'>
                    <form action='{$retryUrl}' method='POST' class='inline' data-confirm='{$confirmRetry}' " . confirmation_dataset($retryUrl) . ">
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-600/20 hover:bg-brand-600 text-brand-400 hover:text-white transition-all'>{$retryLabel}</button>
                    </form>
                    <form action='{$delUrl}' method='POST' class='inline' data-confirm='{$confirmDelete}' " . confirmation_dataset($delUrl, 'DELETE') . ">
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white transition-all'>{$deleteLabel}</button>
                    </form>
                </div>";
            }, 'right');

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

        $html = $this->view->render('admin/queue/index', [
            'pageTitle' => $this->translator->trans('admin.modules.queue.title'),
            'activeRoute' => 'queue',
            'tableHtml' => $tableBuilder->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function stats(Psr7Request $request): Psr7Response
    {
        $failedJobs = $this->failedJobs->count();

        return $this->jsonResponse([
            'queue' => 'default',
            'failed_jobs_count' => (int)$failedJobs,
            'status' => 'active',
        ]);
    }

    public function retry(Psr7Request $request, int $id): Psr7Response
    {
        if ($this->worker !== null) {
            $this->worker->retryFailedJob($id);
        }

        return new Psr7Response(302, ['Location' => route('admin.queue')]);
    }

    public function delete(Psr7Request $request, int $id): Psr7Response
    {
        $failedJob = $this->failedJobs->findById($id);
        if ($failedJob instanceof FailedJob) {
            $this->failedJobs->delete($failedJob);
        }

        return new Psr7Response(302, ['Location' => route('admin.queue')]);
    }

    public function purge(Psr7Request $request): Psr7Response
    {
        if ($this->worker !== null) {
            $this->worker->purgeFailedJobs();
        } else {
            $this->failedJobs->purge();
        }

        return new Psr7Response(302, ['Location' => route('admin.queue')]);
    }
}
