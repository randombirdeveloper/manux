<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Report;
use App\Domain\Entities\User;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminModerationController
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
        $reports = $this->em->findBy(Report::class, [], ['id' => 'DESC'], 50);

        $inspectLabel = htmlspecialchars($this->translator->trans('admin.common.inspect'));
        $resolveLabel = htmlspecialchars($this->translator->trans('admin.modules.moderation.resolve'));
        $dismissLabel = htmlspecialchars($this->translator->trans('admin.modules.moderation.dismiss'));

        $tableBuilder = TableBuilder::create()
            ->addColumn('id', $this->translator->trans('admin.common.id'), null, 'left')
            ->addColumn('target_type', $this->translator->trans('admin.modules.moderation.target_type'), function($val, $row) {
                return "<span class='uppercase text-xs font-bold text-brand-400 bg-brand-600/15 px-2 py-0.5 rounded border border-brand-600/30'>" . htmlspecialchars((string)$val) . " #" . $row['target_id'] . "</span>";
            })
            ->addColumn('reason', $this->translator->trans('admin.modules.moderation.reason'), function($val) {
                return "<span class='text-white font-medium'>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('status', $this->translator->trans('admin.common.status'), function($val) {
                $css = match($val) {
                    'resolved' => 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30',
                    'dismissed' => 'bg-slate-500/15 text-slate-400 border-slate-500/30',
                    default => 'bg-amber-500/15 text-amber-400 border-amber-500/30',
                };
                return "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold uppercase border {$css}'>" . htmlspecialchars((string)$val) . "</span>";
            }, 'center')
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function($val, $row) use ($inspectLabel, $resolveLabel, $dismissLabel) {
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
            $tableBuilder->addRow([
                'id' => $r->id,
                'target_type' => $r->target_type,
                'target_id' => $r->target_id,
                'reason' => $r->reason,
                'status' => $r->status,
            ]);
        }

        $html = $this->view->render('admin/moderation/index', [
            'pageTitle' => $this->translator->trans('admin.modules.moderation.title'),
            'activeRoute' => 'moderation',
            'tableHtml' => $tableBuilder->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function edit(Psr7Request $request, int $id): Psr7Response
    {
        $report = $this->em->find(Report::class, $id);
        if (!$report instanceof Report) {
            return new Psr7Response(302, ['Location' => route('admin.moderation')]);
        }

        $reporter = $this->em->find(User::class, (int)$report->reporter_id);

        $html = $this->view->render('admin/moderation/edit', [
            'pageTitle' => $this->translator->trans('admin.modules.moderation.inspect_report') . ' #' . $report->id,
            'activeRoute' => 'moderation',
            'report' => $report,
            'reporter' => $reporter,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function resolve(Psr7Request $request, int $id): Psr7Response
    {
        $report = $this->em->find(Report::class, $id);
        if ($report instanceof Report) {
            $report->status = 'resolved';
            $this->em->persist($report);
            $this->em->flush();
        }

        return new Psr7Response(302, ['Location' => route('admin.moderation')]);
    }

    public function dismiss(Psr7Request $request, int $id): Psr7Response
    {
        $report = $this->em->find(Report::class, $id);
        if ($report instanceof Report) {
            $report->status = 'dismissed';
            $this->em->persist($report);
            $this->em->flush();
        }

        return new Psr7Response(302, ['Location' => route('admin.moderation')]);
    }
}
