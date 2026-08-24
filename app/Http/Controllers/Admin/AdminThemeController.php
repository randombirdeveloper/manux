<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\Components\DataTableComponent;
use App\View\TemplateEngine;

class AdminThemeController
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
            ['key' => 'name', 'label' => $this->translator->trans('admin.modules.themes.name')],
            ['key' => 'author', 'label' => $this->translator->trans('admin.modules.themes.author')],
            ['key' => 'version', 'label' => $this->translator->trans('admin.modules.themes.version')],
            [
                'key' => 'active',
                'label' => $this->translator->trans('admin.common.status'),
                'formatter' => function ($val) {
                    return $val
                        ? "<span class=\"badge badge-success\">" . $this->translator->trans('admin.modules.themes.active_badge') . "</span>"
                        : "<span class=\"badge badge-secondary\">" . $this->translator->trans('admin.common.inactive') . "</span>";
                }
            ],
        ];

        $themes = [
            ['name' => 'Default Dark / Light', 'author' => 'Forum Team', 'version' => '2.5.0', 'active' => true],
            ['name' => 'Cyberpunk Red Solid', 'author' => 'Theme Studio', 'version' => '1.0.0', 'active' => false],
            ['name' => 'Nordic Frost Light', 'author' => 'UI Lab', 'version' => '1.1.2', 'active' => false],
        ];

        $actions = [
            ['label' => $this->translator->trans('admin.modules.themes.activate'), 'type' => 'primary', 'url' => '#'],
            ['label' => $this->translator->trans('admin.modules.themes.customize'), 'type' => 'secondary', 'url' => '#'],
        ];

        $tableHtml = $this->dataTable->render($columns, $themes, $actions);

        $html = $this->view->render('admin/themes', [
            'pageTitle' => $this->translator->trans('admin.modules.themes.title'),
            'activeRoute' => 'themes',
            'tableHtml' => $tableHtml,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
