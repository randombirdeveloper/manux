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
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $langDir = dirname(__DIR__, 3) . '/lang';
        $locales = [];
        if (is_dir($langDir)) {
            $dirs = scandir($langDir) ?: [];
            foreach ($dirs as $d) {
                if ($d !== '.' && $d !== '..' && is_dir($langDir . '/' . $d)) {
                    $locales[] = $d;
                }
            }
        }

        if (empty($locales)) {
            $locales = ['en', 'tr', 'de'];
        }

        $names = [
            'en' => ['name' => 'English (US)', 'country' => 'us'],
            'tr' => ['name' => 'Türkçe (TR)', 'country' => 'tr'],
            'de' => ['name' => 'Deutsch (DE)', 'country' => 'de'],
        ];

        $defaultLocale = $_ENV['APP_LOCALE'] ?? 'tr';

        $languages = [];
        foreach ($locales as $code) {
            $info = $names[$code] ?? ['name' => strtoupper($code), 'country' => $code];
            $languages[] = [
                'id' => $code,
                'code' => $code,
                'name' => $info['name'],
                'is_default' => ($code === $defaultLocale),
                'country' => $info['country'],
            ];
        }

        $defaultBadge = htmlspecialchars($this->translator->trans('admin.common.default'));
        $editKeysLabel = htmlspecialchars($this->translator->trans('admin.common.edit_keys'));
        $setDefaultLabel = htmlspecialchars($this->translator->trans('admin.common.set_default'));
        $flagAlt = htmlspecialchars($this->translator->trans('admin.common.flag'));

        $queryParams = $request->getQueryParams();
        $perPage = (int)($queryParams['per_page'] ?? 10);
        $page = (int)($queryParams['page'] ?? 1);

        $totalLangs = count($languages);
        $defaultLangName = current(array_filter($languages, fn($l) => !empty($l['is_default'])))['name'] ?? 'Türkçe';

        $tableBuilder = TableBuilder::create()
            ->addStatCard('Toplam Dil', $totalLangs, 'fa-language', 'brand')
            ->addStatCard('Varsayılan Dil', $defaultLangName, 'fa-circle-check', 'emerald')
            ->addStatCard('Çeviri Paketi', 'Tam Uyumlu (%100)', 'fa-square-check', 'purple')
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
                $editUrl = route('admin.languages.edit', ['id' => $row['code']]);
                $setDefaultUrl = route('admin.languages.default', ['id' => $row['code']]);

                $setDefaultBtn = !$row['is_default']
                    ? "<form action='{$setDefaultUrl}' method='POST' class='inline'>" . csrf_field() . "
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-600 hover:bg-brand-700 text-white transition-all shadow-sm shadow-brand-600/30'>{$setDefaultLabel}</button>
                    </form>"
                    : "";

                return "<div class='flex items-center justify-end gap-2'>
                    <a href='{$editUrl}' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-600 hover:bg-brand-700 text-white transition-all shadow-sm shadow-brand-600/30 inline-flex items-center gap-1.5 no-underline'>
                        <i class='fa-solid fa-pen-to-square text-[11px]'></i>
                        <span>{$editKeysLabel}</span>
                    </a>
                    {$setDefaultBtn}
                </div>";
            }, 'right')
            ->enableBulkActions(route('admin.languages.bulk'), [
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

    public function add(Psr7Request $request): Psr7Response
    {
        $html = $this->view->render('admin/languages/add', [
            'pageTitle' => $this->translator->trans('admin.modules.languages.add_language'),
            'activeRoute' => 'languages',
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        return new Psr7Response(302, ['Location' => route('admin.languages')]);
    }

    public function edit(Psr7Request $request, string $id): Psr7Response
    {
        $html = $this->view->render('admin/languages/edit', [
            'pageTitle' => $this->translator->trans('admin.modules.languages.edit_language') . ': ' . htmlspecialchars($id),
            'activeRoute' => 'languages',
            'code' => $id,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function update(Psr7Request $request, string $id): Psr7Response
    {
        return new Psr7Response(302, ['Location' => route('admin.languages')]);
    }

    public function setDefault(Psr7Request $request, string $id): Psr7Response
    {
        return new Psr7Response(302, ['Location' => route('admin.languages')]);
    }

    public function bulkAction(Psr7Request $request): Psr7Response
    {
        return new Psr7Response(302, ['Location' => route('admin.languages')]);
    }
}
