<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Moderation\ModerationCommandService;
use App\Application\Admin\Moderation\ModerationQueryService;
use App\Domain\Entities\Report;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Table\TableBuilder;

class AdminModerationController extends AbstractAdminController
{
    public function __construct(
        private readonly ModerationCommandService $commands,
        private readonly ModerationQueryService $queries,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $reports = $this->queries->getReports(50);

        $inspectLabel = htmlspecialchars($this->trans('admin.common.inspect'));
        $resolveLabel = htmlspecialchars($this->trans('admin.modules.moderation.resolve'));
        $dismissLabel = htmlspecialchars($this->trans('admin.modules.moderation.dismiss'));

        $tableBuilder = TableBuilder::create()
            ->addColumn('id', $this->trans('admin.common.id'), null, 'left')
            ->addColumn('target_type', $this->trans('admin.modules.moderation.target_type'), function($val, $row) {
                return "<span class='uppercase text-xs font-bold text-brand-400 bg-brand-600/15 px-2 py-0.5 rounded border border-brand-600/30'>" . htmlspecialchars((string)$val) . " #" . $row['target_id'] . "</span>";
            })
            ->addColumn('reason', $this->trans('admin.modules.moderation.reason'), function($val) {
                return "<span class='text-white font-medium'>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('status', $this->trans('admin.common.status'), function($val) {
                $css = match($val) {
                    'resolved' => 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30',
                    'dismissed' => 'bg-slate-500/15 text-slate-400 border-slate-500/30',
                    default => 'bg-amber-500/15 text-amber-400 border-amber-500/30',
                };
                return "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold uppercase border {$css}'>" . htmlspecialchars((string)$val) . "</span>";
            }, 'center')
            ->addColumn('actions', $this->trans('admin.common.actions'), function($val, $row) use ($inspectLabel, $resolveLabel, $dismissLabel) {
                $inspectUrl = route('admin.moderation.edit', ['id' => $row['id']]);
                $resolveUrl = route('admin.moderation.resolve', ['id' => $row['id']]);
                $dismissUrl = route('admin.moderation.dismiss', ['id' => $row['id']]);

                return "<div class='flex items-center justify-end gap-2'>
                    <a href='{$inspectUrl}' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-dark-bg hover:bg-dark-hover text-white transition-all no-underline'>{$inspectLabel}</a>
                    <form action='{$resolveUrl}' method='POST' class='inline'>" . csrf_field() . "
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-600/20 hover:bg-emerald-600 text-emerald-400 hover:text-white transition-all'>{$resolveLabel}</button>
                    </form>
                    <form action='{$dismissUrl}' method='POST' class='inline'>" . csrf_field() . "
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-600/20 hover:bg-slate-600 text-slate-400 hover:text-white transition-all'>{$dismissLabel}</button>
                    </form>
                </div>";
            }, 'right');

        foreach ($reports as $r) {
            if ($r instanceof Report) {
                $tableBuilder->addRow([
                    'id' => $r->id,
                    'target_type' => $r->target_type,
                    'target_id' => $r->target_id,
                    'reason' => $r->reason,
                    'status' => $r->status,
                ]);
            }
        }

        return $this->render('admin/moderation/index', [
            'pageTitle' => $this->trans('admin.modules.moderation.title'),
            'activeRoute' => 'moderation',
            'tableHtml' => $tableBuilder->render(),
        ]);
    }

    public function edit(Psr7Request $request, int $id): Psr7Response
    {
        $report = $this->queries->getReport($id);
        if ($report === null) {
            return $this->redirect(route('admin.moderation'));
        }

        $reporter = $this->queries->getReporter((int)$report->reporter_id);

        return $this->render('admin/moderation/edit', [
            'pageTitle' => $this->trans('admin.modules.moderation.inspect_report') . ' #' . $report->id,
            'activeRoute' => 'moderation',
            'report' => $report,
            'reporter' => $reporter,
        ]);
    }

    public function resolve(Psr7Request $request, int $id): Psr7Response
    {
        $this->commands->resolve($id);
        $this->flashSuccess($this->trans('admin.common.success'));
        return $this->redirect(route('admin.moderation'));
    }

    public function dismiss(Psr7Request $request, int $id): Psr7Response
    {
        $this->commands->dismiss($id);
        $this->flashSuccess($this->trans('admin.common.success'));
        return $this->redirect(route('admin.moderation'));
    }
}
