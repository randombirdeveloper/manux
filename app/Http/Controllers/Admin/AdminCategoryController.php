<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Database\EntityManager;
use App\Domain\Entities\Category;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\Components\DataTableComponent;
use App\View\TemplateEngine;

class AdminCategoryController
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
        $categories = $this->em->findAll(Category::class);

        $columns = [
            ['key' => 'id', 'label' => 'ID'],
            ['key' => 'name', 'label' => $this->translator->trans('admin.modules.categories.name')],
            ['key' => 'slug', 'label' => $this->translator->trans('admin.modules.categories.slug')],
            ['key' => 'description', 'label' => $this->translator->trans('admin.nav.general')],
        ];

        $actions = [
            ['label' => $this->translator->trans('admin.common.edit'), 'type' => 'secondary', 'url' => '#'],
            ['label' => $this->translator->trans('admin.common.delete'), 'type' => 'danger', 'url' => '#'],
        ];

        $tableHtml = $this->dataTable->render($columns, $categories, $actions);

        $html = $this->view->render('admin/categories', [
            'pageTitle' => $this->translator->trans('admin.modules.categories.title'),
            'activeRoute' => 'categories',
            'tableHtml' => $tableHtml,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
