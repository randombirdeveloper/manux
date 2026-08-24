<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\Components\DataTableComponent;
use App\View\TemplateEngine;

class AdminLanguageController
{
    private TemplateEngine $view;
    private Translator $translator;
    private DataTableComponent $dataTable;

    public function __construct(?TemplateEngine $view = null, ?Translator $translator = null, ?DataTableComponent $dataTable = null)
    {
        $this->view = $view ?? new TemplateEngine();
        $this->translator = $translator ?? new Translator();
        $this->dataTable = $dataTable ?? new DataTableComponent($this->translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $columns = [
            ['key' => 'code', 'label' => $this->translator->trans('admin.modules.languages.code')],
            ['key' => 'name', 'label' => $this->translator->trans('admin.modules.languages.name')],
            [
                'key' => 'is_default',
                'label' => $this->translator->trans('admin.modules.languages.is_default'),
                'formatter' => function ($val) {
                    return $val
                        ? "<span class=\"badge badge-success\">" . $this->translator->trans('admin.modules.languages.is_default') . "</span>"
                        : "<span class=\"badge badge-ghost\">-</span>";
                }
            ],
        ];

        $languages = [
            ['code' => 'en', 'name' => 'English (US)', 'is_default' => true],
            ['code' => 'tr', 'name' => 'Türkçe (TR)', 'is_default' => false],
            ['code' => 'de', 'name' => 'Deutsch (DE)', 'is_default' => false],
        ];

        $actions = [
            ['label' => $this->translator->trans('admin.modules.languages.edit_keys'), 'type' => 'secondary', 'url' => '#'],
            ['label' => $this->translator->trans('admin.modules.languages.set_default'), 'type' => 'ghost', 'url' => '#'],
        ];

        $tableHtml = $this->dataTable->render($columns, $languages, $actions);

        $html = $this->view->render('admin/languages', [
            'pageTitle' => $this->translator->trans('admin.modules.languages.title'),
            'activeRoute' => 'languages',
            'tableHtml' => $tableHtml,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
