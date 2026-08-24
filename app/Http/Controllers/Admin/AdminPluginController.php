<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\Components\DataTableComponent;
use App\View\TemplateEngine;

class AdminPluginController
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
            ['key' => 'name', 'label' => $this->translator->trans('admin.modules.plugins.name')],
            ['key' => 'version', 'label' => $this->translator->trans('admin.modules.plugins.version')],
            ['key' => 'author', 'label' => $this->translator->trans('admin.modules.plugins.author')],
            [
                'key' => 'status',
                'label' => $this->translator->trans('admin.common.status'),
                'formatter' => function ($val) {
                    $active = $val === 'active';
                    $badgeClass = $active ? 'badge-success' : 'badge-danger';
                    $text = $active ? $this->translator->trans('admin.common.active') : $this->translator->trans('admin.common.inactive');
                    return "<span class=\"badge {$badgeClass}\">{$text}</span>";
                }
            ],
        ];

        $plugins = [
            ['name' => 'SEO Meta Optimizer', 'version' => '1.2.0', 'author' => 'Forum Team', 'status' => 'active'],
            ['name' => 'Spam AntiBot Guard', 'version' => '2.0.1', 'author' => 'Security Co', 'status' => 'active'],
            ['name' => 'Meilisearch Driver', 'version' => '1.0.0', 'author' => 'Search Inc', 'status' => 'inactive'],
        ];

        $actions = [
            ['label' => $this->translator->trans('admin.common.edit'), 'type' => 'secondary', 'url' => '#'],
            ['label' => $this->translator->trans('admin.modules.plugins.disable'), 'type' => 'ghost', 'url' => '#'],
        ];

        $tableHtml = $this->dataTable->render($columns, $plugins, $actions);

        $html = $this->view->render('admin/plugins', [
            'pageTitle' => $this->translator->trans('admin.modules.plugins.title'),
            'activeRoute' => 'plugins',
            'tableHtml' => $tableHtml,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
