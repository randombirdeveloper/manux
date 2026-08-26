<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Database\EntityManager;
use App\Domain\Entities\Thread;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminTopicController
{
    private EntityManager $em;
    private TemplateEngine $view;
    private Translator $translator;

    public function __construct(?EntityManager $em = null, ?TemplateEngine $view = null, ?Translator $translator = null)
    {
        $this->em = $em ?? new EntityManager();
        $this->view = $view ?? new TemplateEngine();
        $this->translator = $translator ?? new Translator();
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $threads = $this->em->findBy(Thread::class, [], ['id' => 'DESC'], 50);

        $lockLabel = htmlspecialchars($this->translator->trans('admin.modules.topics.lock'));
        $unlockLabel = htmlspecialchars($this->translator->trans('admin.modules.topics.unlock'));
        $deleteLabel = htmlspecialchars($this->translator->trans('admin.common.delete'));
        $openLabel = htmlspecialchars($this->translator->trans('admin.common.open'));

        $queryParams = $request->getQueryParams();
        $perPage = (int)($queryParams['per_page'] ?? 10);
        $page = (int)($queryParams['page'] ?? 1);

        $tableBuilder = TableBuilder::create()
            ->addColumn('id', $this->translator->trans('admin.common.id'), null, 'left')
            ->addColumn('title', $this->translator->trans('admin.modules.topics.topic_title'), function($val) {
                return "<span class='text-white font-bold'>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('views', $this->translator->trans('admin.modules.topics.views'), null, 'center')
            ->addColumn('is_locked', $this->translator->trans('admin.common.status'), function($val) use ($lockLabel, $openLabel) {
                return $val
                    ? "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-500/15 text-amber-400 uppercase'>{$lockLabel}</span>"
                    : "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400 uppercase'>{$openLabel}</span>";
            }, 'center')
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function($val, $row) use ($lockLabel, $deleteLabel) {
                return "<div class='flex justify-end gap-2'>
                    <button type='button' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-dark-bg hover:bg-dark-hover text-white transition-all'>{$lockLabel}</button>
                    <button type='button' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white transition-all'>{$deleteLabel}</button>
                </div>";
            }, 'right')
            ->enableBulkActions(route('admin.topics'), [
                'lock' => ['label' => $this->translator->trans('admin.modules.topics.lock'), 'confirm' => false],
                'unlock' => ['label' => $this->translator->trans('admin.modules.topics.unlock'), 'confirm' => false],
                'trash' => ['label' => $this->translator->trans('admin.common.trash'), 'confirm' => false],
                'delete' => ['label' => $this->translator->trans('admin.common.delete'), 'confirm' => true],
            ])
            ->enablePagination($perPage, $page);

        if (!empty($threads)) {
            foreach ($threads as $t) {
                $tableBuilder->addRow([
                    'id' => $t->id,
                    'title' => $t->title,
                    'views' => $t->views ?? 0,
                    'is_locked' => $t->is_locked ?? false,
                ]);
            }
        }

        $html = $this->view->render('admin/topics/index', [
            'pageTitle' => $this->translator->trans('admin.modules.topics.title'),
            'activeRoute' => 'topics',
            'tableHtml' => $tableBuilder->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
