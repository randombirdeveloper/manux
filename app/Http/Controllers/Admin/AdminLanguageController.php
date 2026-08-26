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
            ['id' => 'en', 'code' => 'en', 'name' => 'English (US)', 'is_default' => true, 'country' => 'us'],
            ['id' => 'tr', 'code' => 'tr', 'name' => 'Türkçe (TR)', 'is_default' => false, 'country' => 'tr'],
            ['id' => 'de', 'code' => 'de', 'name' => 'Deutsch (DE)', 'is_default' => false, 'country' => 'de'],
        ];

        $defaultBadge = htmlspecialchars($this->translator->trans('admin.common.default'));
        $editKeysLabel = htmlspecialchars($this->translator->trans('admin.common.edit_keys'));
        $setDefaultLabel = htmlspecialchars($this->translator->trans('admin.common.set_default'));
        $flagAlt = htmlspecialchars($this->translator->trans('admin.common.flag'));

        $queryParams = $request->getQueryParams();
        $perPage = (int)($queryParams['per_page'] ?? 10);
        $page = (int)($queryParams['page'] ?? 1);

        $tableBuilder = TableBuilder::create()
            ->addColumn('code', $this->translator->trans('admin.modules.languages.code'), function($val, $row) use ($flagAlt) {
                $country = $row['country'] ?? 'tr';
                $flagUrl = "https://flagcdn.com/w40/{$country}.png";
                return "<span class='inline-flex items-center gap-2 font-mono text-xs text-brand-400 bg-brand-600/10 px-2.5 py-1 rounded border border-brand-600/20'><img src='{$flagUrl}' alt='{$flagAlt}' class='w-4 h-3 object-cover rounded-sm shadow-sm' /> " . strtoupper((string)$val) . "</span>";
            })
            ->addColumn('name', $this->translator->trans('admin.modules.languages.name'), function($val) {
                return "<span class='text-white font-bold'>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('is_default', $this->translator->trans('admin.modules.languages.is_default'), function($val) use ($defaultBadge) {
                return $val
                    ? "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400 uppercase'>{$defaultBadge}</span>"
                    : "<span class='text-dark-muted'>-</span>";
            }, 'center')
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function($val, $row) use ($editKeysLabel, $setDefaultLabel) {
                return "<div class='flex justify-end gap-2'>
                    <button type='button' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-dark-bg hover:bg-dark-hover text-white transition-all'>{$editKeysLabel}</button>
                    " . (!$row['is_default'] ? "<button type='button' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-600/20 hover:bg-brand-600 text-brand-400 hover:text-white transition-all'>{$setDefaultLabel}</button>" : "") . "
                </div>";
            }, 'right')
            ->enableBulkActions(route('admin.languages'), [
                'set_default' => ['label' => $this->translator->trans('admin.common.set_default'), 'confirm' => false],
            ], 'code')
            ->enablePagination($perPage, $page);

        foreach ($languages as $lang) {
            $tableBuilder->addRow($lang);
        }

        $html = $this->view->render('admin/languages/index', [
            'pageTitle' => $this->translator->trans('admin.modules.languages.title'),
            'activeRoute' => 'languages',
            'tableHtml' => $tableBuilder->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
