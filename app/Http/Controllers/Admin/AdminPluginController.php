<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminPluginController
{
    private TemplateEngine $view;
    private Translator $translator;

    public function __construct(?TemplateEngine $view = null, ?Translator $translator = null)
    {
        $this->view = $view ?? new TemplateEngine();
        $this->translator = $translator ?? new Translator();
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $plugins = [
            ['name' => 'SEO Meta Optimizer', 'version' => '1.2.0', 'author' => 'Forum Team', 'status' => 'active'],
            ['name' => 'Spam AntiBot Guard', 'version' => '2.0.1', 'author' => 'Security Co', 'status' => 'active'],
            ['name' => 'Meilisearch Driver', 'version' => '1.0.0', 'author' => 'Search Inc', 'status' => 'inactive'],
        ];

        $tableBuilder = TableBuilder::create()
            ->addColumn('name', $this->translator->trans('admin.modules.plugins.name'), function($val) {
                return "<div class='flex items-center gap-2.5'>
                    <span class='w-7 h-7 rounded-lg bg-brand-600/15 text-brand-500 flex items-center justify-center text-xs'><i class='fa-solid fa-puzzle-piece'></i></span>
                    <span class='text-white font-bold'>" . htmlspecialchars((string)$val) . "</span>
                </div>";
            })
            ->addColumn('version', $this->translator->trans('admin.modules.plugins.version'), function($val) {
                return "<span class='font-mono text-xs text-dark-muted bg-dark-bg px-2 py-0.5 rounded border border-dark-border'>v" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('author', $this->translator->trans('admin.modules.plugins.author'), function($val) {
                return "<span class='text-dark-muted'>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('status', $this->translator->trans('admin.common.status'), function($val) {
                return $val === 'active'
                    ? "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400 uppercase'>Active</span>"
                    : "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-500/15 text-rose-400 uppercase'>Inactive</span>";
            }, 'center')
            ->addColumn('actions', 'Actions', function($val, $row) {
                $toggleText = $row['status'] === 'active' ? 'Disable' : 'Enable';
                $toggleColor = $row['status'] === 'active' ? 'bg-rose-600/20 text-rose-400 hover:bg-rose-600' : 'bg-emerald-600/20 text-emerald-400 hover:bg-emerald-600';
                return "<div class='flex justify-end gap-2'>
                    <button type='button' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-dark-bg hover:bg-dark-hover text-white transition-all'>Settings</button>
                    <button type='button' class='px-3 py-1.5 rounded-lg text-xs font-semibold {$toggleColor} hover:text-white transition-all'>{$toggleText}</button>
                </div>";
            }, 'right');

        foreach ($plugins as $plugin) {
            $tableBuilder->addRow($plugin);
        }

        $html = $this->view->render('admin/plugins', [
            'pageTitle' => $this->translator->trans('admin.modules.plugins.title'),
            'activeRoute' => 'plugins',
            'tableHtml' => $tableBuilder->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
