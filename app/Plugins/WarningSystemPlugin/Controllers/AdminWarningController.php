<?php

declare(strict_types=1);

namespace App\Plugins\WarningSystemPlugin\Controllers;

use App\Form\FormBuilder;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\Moderation\Domain\Repository\WarningReasonRepositoryInterface;
use App\Modules\Moderation\Domain\Repository\WarningRepositoryInterface;
use App\Plugins\WarningSystemPlugin\Entities\UserWarning;
use App\Plugins\WarningSystemPlugin\Entities\WarningReason;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminWarningController
{
    private WarningReasonRepositoryInterface $reasonRepository;
    private WarningRepositoryInterface $warningRepository;
    private TemplateEngine $view;
    private Translator $translator;

    public function __construct(
        ?WarningReasonRepositoryInterface $reasonRepository = null,
        ?TemplateEngine $view = null,
        ?Translator $translator = null,
        ?WarningRepositoryInterface $warningRepository = null
    ) {
        $this->reasonRepository = $reasonRepository ?? app(WarningReasonRepositoryInterface::class);
        $this->warningRepository = $warningRepository ?? app(WarningRepositoryInterface::class);
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $reasons = $this->reasonRepository->findAll();
        $warnings = $this->warningRepository->all();

        $editLabel = htmlspecialchars($this->translator->trans('admin.common.edit'));
        $deleteLabel = htmlspecialchars($this->translator->trans('admin.common.delete'));
        $confirmDel = htmlspecialchars($this->translator->trans('admin.modules.warnings.confirm_delete_reason'));

        $reasonsTable = TableBuilder::create()
            ->addColumn('id', $this->translator->trans('admin.common.id'), null, 'left')
            ->addColumn('title', $this->translator->trans('admin.modules.warnings.reason_title'), function ($val) {
                return "<span class='text-white font-bold'>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('points', $this->translator->trans('admin.modules.warnings.points'), function ($val) {
                return "<span class='font-mono text-xs text-amber-400 bg-amber-500/10 px-2 py-0.5 rounded border border-amber-500/20 font-bold'>+{$val}%</span>";
            }, 'center')
            ->addColumn('duration_days', $this->translator->trans('admin.modules.warnings.duration_days'), function ($val) {
                return "<span class='font-mono text-xs text-dark-muted'>{$val} " . htmlspecialchars($this->translator->trans('admin.modules.warnings.days')) . "</span>";
            }, 'center')
            ->addColumn('status', $this->translator->trans('admin.common.status'), function ($val) {
                return $val
                    ? "<span class='px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20'>" . htmlspecialchars($this->translator->trans('admin.common.active')) . "</span>"
                    : "<span class='px-2 py-0.5 rounded text-[11px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/20'>" . htmlspecialchars($this->translator->trans('admin.common.inactive')) . "</span>";
            }, 'center')
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function ($val, $row) use ($editLabel, $deleteLabel, $confirmDel) {
                $editUrl = route('admin.warnings.reasons.edit', ['id' => $row['id']]);
                $delUrl = route('admin.warnings.reasons.delete', ['id' => $row['id']]);

                return "<div class='flex items-center justify-end gap-2'>
                    <a href='{$editUrl}' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-600/20 hover:bg-brand-600 text-brand-400 hover:text-white transition-all no-underline'>{$editLabel}</a>
                    <form action='{$delUrl}' method='POST' class='inline' data-confirm='{$confirmDel}' " . confirmation_dataset($delUrl, 'DELETE') . ">" . csrf_field() . "
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white transition-all'>{$deleteLabel}</button>
                    </form>
                </div>";
            }, 'right');

        foreach ($reasons as $r) {
            $rArr = (array)$r;
            $reasonsTable->addRow([
                'id' => $rArr['id'] ?? null,
                'title' => $rArr['title'] ?? '',
                'points' => $rArr['points'] ?? 0,
                'duration_days' => $rArr['duration_days'] ?? 0,
                'status' => !empty($rArr['is_active']),
            ]);
        }

        $form = FormBuilder::create(route('admin.warnings.reasons.store'), 'POST')
            ->setSubmitLabel($this->translator->trans('admin.modules.warnings.add_reason'))
            ->text('title', ['label' => $this->translator->trans('admin.modules.warnings.reason_title'), 'required' => true, 'placeholder' => $this->translator->trans('admin.modules.warnings.reason_placeholder')])
            ->number('points', ['label' => $this->translator->trans('admin.modules.warnings.points'), 'value' => '20', 'required' => true])
            ->number('duration_days', ['label' => $this->translator->trans('admin.modules.warnings.duration_days'), 'value' => '30', 'required' => true])
            ->toggle('is_active', ['label' => $this->translator->trans('admin.common.active'), 'checked' => true]);

        $html = $this->view->render('admin/warnings/index', [
            'pageTitle' => $this->translator->trans('admin.modules.warnings.title'),
            'activeRoute' => 'warnings',
            'reasonsTableHtml' => $reasonsTable->render(),
            'addReasonFormHtml' => $form->render(),
            'recentWarnings' => $warnings,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function storeReason(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $title = trim((string)($body['title'] ?? ''));

        if ($title !== '') {
            $reason = new WarningReason();
            $reason->title = $title;
            $reason->points = max(1, (int)($body['points'] ?? 20));
            $reason->duration_days = max(1, (int)($body['duration_days'] ?? 30));
            $reason->is_active = !empty($body['is_active']);

            $this->reasonRepository->save($reason);
        }

        return new Psr7Response(302, ['Location' => route('admin.warnings')]);
    }

    public function editReason(Psr7Request $request, int $id): Psr7Response
    {
        $reason = $this->reasonRepository->findById($id);
        if ($reason === null) {
            return new Psr7Response(302, ['Location' => route('admin.warnings')]);
        }
        $rObj = (object)(array)$reason;

        $form = FormBuilder::create(route('admin.warnings.reasons.update', ['id' => $rObj->id]), 'POST')
            ->setSubmitLabel($this->translator->trans('admin.common.save'))
            ->text('title', ['label' => $this->translator->trans('admin.modules.warnings.reason_title'), 'value' => $rObj->title, 'required' => true])
            ->number('points', ['label' => $this->translator->trans('admin.modules.warnings.points'), 'value' => (string)$rObj->points, 'required' => true])
            ->number('duration_days', ['label' => $this->translator->trans('admin.modules.warnings.duration_days'), 'value' => (string)$rObj->duration_days, 'required' => true])
            ->toggle('is_active', ['label' => $this->translator->trans('admin.common.active'), 'checked' => !empty($rObj->is_active)]);

        $html = $this->view->render('admin/warnings/edit_reason', [
            'pageTitle' => $this->translator->trans('admin.modules.warnings.edit_reason'),
            'activeRoute' => 'warnings',
            'reason' => $rObj,
            'formHtml' => $form->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function updateReason(Psr7Request $request, int $id): Psr7Response
    {
        $reason = $this->reasonRepository->findById($id);
        if ($reason !== null) {
            $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
            $rArr = (array)$reason;
            $updated = new WarningReason();
            $updated->id = $id;
            $updated->title = trim((string)($body['title'] ?? ($rArr['title'] ?? '')));
            $updated->points = max(1, (int)($body['points'] ?? ($rArr['points'] ?? 20)));
            $updated->duration_days = max(1, (int)($body['duration_days'] ?? ($rArr['duration_days'] ?? 30)));
            $updated->is_active = !empty($body['is_active']);

            $this->reasonRepository->save($updated);
        }

        return new Psr7Response(302, ['Location' => route('admin.warnings')]);
    }

    public function destroyReason(Psr7Request $request, int $id): Psr7Response
    {
        $reason = $this->reasonRepository->findById($id);
        if ($reason !== null) {
            $this->reasonRepository->delete((object)(array)$reason);
        }

        return new Psr7Response(302, ['Location' => route('admin.warnings')]);
    }
}
