<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminLanguageController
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
        $languages = [
            ['code' => 'en', 'name' => 'English (US)', 'is_default' => true, 'flag' => '🇺🇸'],
            ['code' => 'tr', 'name' => 'Türkçe (TR)', 'is_default' => false, 'flag' => '🇹🇷'],
            ['code' => 'de', 'name' => 'Deutsch (DE)', 'is_default' => false, 'flag' => '🇩🇪'],
        ];

        $tableBuilder = TableBuilder::create()
            ->addColumn('code', $this->translator->trans('admin.modules.languages.code'), function($val, $row) {
                return "<span class='font-mono text-xs text-brand-400 bg-brand-600/10 px-2 py-1 rounded border border-brand-600/20'>{$row['flag']} " . strtoupper((string)$val) . "</span>";
            })
            ->addColumn('name', $this->translator->trans('admin.modules.languages.name'), function($val) {
                return "<span class='text-white font-bold'>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('is_default', $this->translator->trans('admin.modules.languages.is_default'), function($val) {
                return $val
                    ? "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400 uppercase'>Default</span>"
                    : "<span class='text-dark-muted'>-</span>";
            }, 'center')
            ->addColumn('actions', 'Actions', function($val, $row) {
                return "<div class='flex justify-end gap-2'>
                    <button type='button' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-dark-bg hover:bg-dark-hover text-white transition-all'>Edit Keys</button>
                    " . (!$row['is_default'] ? "<button type='button' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-600/20 hover:bg-brand-600 text-brand-400 hover:text-white transition-all'>Set Default</button>" : "") . "
                </div>";
            }, 'right');

        foreach ($languages as $lang) {
            $tableBuilder->addRow($lang);
        }

        $html = $this->view->render('admin/languages', [
            'pageTitle' => $this->translator->trans('admin.modules.languages.title'),
            'activeRoute' => 'languages',
            'tableHtml' => $tableBuilder->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
