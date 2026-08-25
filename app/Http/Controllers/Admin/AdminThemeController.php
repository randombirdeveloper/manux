<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminThemeController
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
        $themes = [
            ['name' => 'Default Dark / Light', 'author' => 'Forum Team', 'version' => '2.5.0', 'active' => true],
            ['name' => 'Cyberpunk Red Solid', 'author' => 'Theme Studio', 'version' => '1.0.0', 'active' => false],
            ['name' => 'Nordic Frost Light', 'author' => 'UI Lab', 'version' => '1.1.2', 'active' => false],
        ];

        $tableBuilder = TableBuilder::create()
            ->addColumn('name', $this->translator->trans('admin.modules.themes.name'), function($val) {
                return "<div class='flex items-center gap-2.5'>
                    <span class='w-7 h-7 rounded-lg bg-brand-600/15 text-brand-500 flex items-center justify-center text-xs'><i class='fa-solid fa-masks-theater'></i></span>
                    <span class='text-white font-bold'>" . htmlspecialchars((string)$val) . "</span>
                </div>";
            })
            ->addColumn('author', $this->translator->trans('admin.modules.themes.author'), function($val) {
                return "<span class='text-dark-muted'>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('version', $this->translator->trans('admin.modules.themes.version'), function($val) {
                return "<span class='font-mono text-xs text-dark-muted bg-dark-bg px-2 py-0.5 rounded border border-dark-border'>v" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('active', $this->translator->trans('admin.common.status'), function($val) {
                return $val
                    ? "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400 uppercase'>Active</span>"
                    : "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-500/15 text-slate-400 uppercase'>Inactive</span>";
            }, 'center')
            ->addColumn('actions', 'Actions', function($val, $row) {
                return "<div class='flex justify-end gap-2'>
                    <button type='button' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-dark-bg hover:bg-dark-hover text-white transition-all'>Customize</button>
                    " . (!$row['active'] ? "<button type='button' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-600 hover:bg-brand-700 text-white transition-all'>Activate</button>" : "") . "
                </div>";
            }, 'right');

        foreach ($themes as $theme) {
            $tableBuilder->addRow($theme);
        }

        $html = $this->view->render('admin/themes', [
            'pageTitle' => $this->translator->trans('admin.modules.themes.title'),
            'activeRoute' => 'themes',
            'tableHtml' => $tableBuilder->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
