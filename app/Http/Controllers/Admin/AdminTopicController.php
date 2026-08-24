<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Database\EntityManager;
use App\Domain\Entities\Thread;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\Components\DataTableComponent;
use App\View\TemplateEngine;

class AdminTopicController
{
    private EntityManager $em;
    private TemplateEngine $view;
    private Translator $translator;
    private DataTableComponent $dataTable;

    public function __construct(?EntityManager $em = null, ?TemplateEngine $view = null, ?Translator $translator = null, ?DataTableComponent $dataTable = null)
    {
        $this->em = $em ?? new EntityManager();
        $this->view = $view ?? new TemplateEngine();
        $this->translator = $translator ?? new Translator();
        $this->dataTable = $dataTable ?? new DataTableComponent($this->translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $threads = $this->em->findBy(Thread::class, [], ['id' => 'DESC'], 20);

        $columns = [
            ['key' => 'id', 'label' => 'ID'],
            ['key' => 'title', 'label' => $this->translator->trans('admin.modules.topics.topic_title')],
            ['key' => 'views', 'label' => $this->translator->trans('admin.modules.topics.views')],
            [
                'key' => 'is_locked',
                'label' => $this->translator->trans('admin.common.status'),
                'formatter' => function ($val) {
                    return $val
                        ? "<span class=\"badge badge-warning\">Locked</span>"
                        : "<span class=\"badge badge-success\">Open</span>";
                }
            ],
        ];

        $actions = [
            ['label' => $this->translator->trans('admin.modules.topics.lock'), 'type' => 'secondary', 'url' => '#'],
            ['label' => $this->translator->trans('admin.common.delete'), 'type' => 'danger', 'url' => '#'],
        ];

        $tableHtml = $this->dataTable->render($columns, $threads, $actions);

        $html = $this->view->render('admin/topics', [
            'pageTitle' => $this->translator->trans('admin.modules.topics.title'),
            'activeRoute' => 'topics',
            'tableHtml' => $tableHtml,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
