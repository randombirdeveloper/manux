<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Languages\LanguageAdminService;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Table\TableBuilder;

class AdminLanguageController extends AbstractAdminController
{
    public function __construct(
        private readonly LanguageAdminService $languageService,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $languages = $this->languageService->getLanguages();

        $defaultBadge = sanitize($this->trans('admin.common.default'));
        $editKeysLabel = sanitize($this->trans('admin.common.edit_keys'));
        $setDefaultLabel = sanitize($this->trans('admin.common.set_default'));
        $flagAlt = sanitize($this->trans('admin.common.flag'));

        $queryParams = $request->getQueryParams();
        $perPage = $this->sanitizePerPage($queryParams['per_page'] ?? 10);
        $page = max(1, (int)($queryParams['page'] ?? 1));

        $totalLangs = count($languages);
        $defaultLangName = current(array_filter($languages, fn ($l) => !empty($l['is_default'])))['name'] ?? 'Türkçe';

        $tableBuilder = TableBuilder::create()
            ->addStatCard($this->trans('admin.modules.languages.total_languages'), $totalLangs, 'fa-language', 'brand')
            ->addStatCard($this->trans('admin.modules.languages.default_language'), $defaultLangName, 'fa-circle-check', 'emerald')
            ->addStatCard($this->trans('admin.modules.languages.translation_package'), $this->trans('admin.modules.languages.fully_compatible'), 'fa-square-check', 'purple')
            ->addColumn('code', $this->trans('admin.modules.languages.code'), function ($val, $row) use ($flagAlt) {
                $country = $row['country'] ?? 'tr';
                $flagUrl = "https://flagcdn.com/w40/{$country}.png";
                return "<span class='inline-flex items-center gap-2 font-mono text-xs text-brand-400 bg-brand-600/10 px-2.5 py-1 rounded border border-brand-600/20'><img src='{$flagUrl}' alt='{$flagAlt}' class='w-4 h-3 object-cover rounded-sm shadow-sm' /> " . strtoupper((string)$val) . "</span>";
            })
            ->addColumn('name', $this->trans('admin.modules.languages.name'), function ($val) {
                return "<span class='text-white font-bold'>" . sanitize((string)$val) . "</span>";
            })
            ->addColumn('is_default', $this->trans('admin.modules.languages.is_default'), function ($val) use ($defaultBadge) {
                return $val
                    ? "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400 uppercase'>{$defaultBadge}</span>"
                    : "<span class='text-dark-muted'>-</span>";
            }, 'center')
            ->addColumn('actions', $this->trans('admin.common.actions'), function ($val, $row) use ($editKeysLabel, $setDefaultLabel) {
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
                'set_default' => ['label' => $this->trans('admin.common.set_default'), 'confirm' => false],
            ], 'code')
            ->enablePagination($perPage, $page);

        foreach ($languages as $lang) {
            $tableBuilder->addRow($lang);
        }

        return $this->render('admin/languages/index', [
            'pageTitle' => $this->trans('admin.modules.languages.title'),
            'activeRoute' => 'languages',
            'tableHtml' => $tableBuilder->render(),
        ]);
    }

    public function add(Psr7Request $request): Psr7Response
    {
        return $this->render('admin/languages/add', [
            'pageTitle' => $this->trans('admin.modules.languages.add_language'),
            'activeRoute' => 'languages',
        ]);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $this->flashSuccess($this->trans('admin.common.success'));
        return $this->redirect(route('admin.languages'));
    }

    public function edit(Psr7Request $request, string $id): Psr7Response
    {
        $cleanCode = preg_replace('/[^a-zA-Z0-9_-]/', '', $id) ?: 'tr';
        $groupData = \App\Core\I18n\TranslationSourceRegistry::getDefaultInstance()->getGroup($cleanCode, 'messages');
        $translationsJson = json_encode(
            !empty($groupData) ? $groupData : ['app' => ['name' => 'Manux']],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        ) ?: "{}";

        return $this->render('admin/languages/edit', [
            'pageTitle' => $this->trans('admin.modules.languages.edit_language') . ': ' . sanitize($id),
            'activeRoute' => 'languages',
            'code' => $id,
            'translationsJson' => $translationsJson,
        ]);
    }

    public function update(Psr7Request $request, string $id): Psr7Response
    {
        $this->flashSuccess($this->trans('admin.common.success'));
        return $this->redirect(route('admin.languages'));
    }

    public function setDefault(Psr7Request $request, string $id): Psr7Response
    {
        $this->flashSuccess($this->trans('admin.common.success'));
        return $this->redirect(route('admin.languages'));
    }

    public function bulkAction(Psr7Request $request): Psr7Response
    {
        $this->flashSuccess($this->trans('admin.common.success'));
        return $this->redirect(route('admin.languages'));
    }
}
