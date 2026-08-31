<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Table\TableBuilder;
use App\View\TemplateEngine;
use App\View\ThemeManager;

class AdminThemeController
{
    private TemplateEngine $view;
    private Translator $translator;
    private ThemeManager $themeManager;

    public function __construct(?TemplateEngine $view = null, ?Translator $translator = null, ?ThemeManager $themeManager = null)
    {
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->themeManager = $themeManager ?? app(ThemeManager::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $rawThemes = $this->themeManager->getAvailableThemes();
        $themes = [];
        foreach ($rawThemes as $t) {
            $themes[] = [
                'id' => $t['name'] ?? 'Theme',
                'name' => $t['name'] ?? 'Theme',
                'author' => $t['author'] ?? 'Forum Team',
                'version' => $t['version'] ?? '1.0.0',
                'active' => !empty($t['is_active']),
            ];
        }

        if (empty($themes)) {
            $themes = [
                ['id' => 'default', 'name' => 'Default Theme', 'author' => 'Forum Team', 'version' => '1.0.0', 'active' => true],
            ];
        }

        $activeBadge = htmlspecialchars($this->translator->trans('admin.common.active'));
        $inactiveBadge = htmlspecialchars($this->translator->trans('admin.common.inactive'));
        $customizeLabel = htmlspecialchars($this->translator->trans('admin.common.customize'));
        $activateLabel = htmlspecialchars($this->translator->trans('admin.common.activate'));

        $queryParams = $request->getQueryParams();
        $perPage = (int)($queryParams['per_page'] ?? 10);
        $page = (int)($queryParams['page'] ?? 1);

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
            ->addColumn('active', $this->translator->trans('admin.common.status'), function($val) use ($activeBadge, $inactiveBadge) {
                return $val
                    ? "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400 uppercase'>{$activeBadge}</span>"
                    : "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-500/15 text-slate-400 uppercase'>{$inactiveBadge}</span>";
            }, 'center')
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function($val, $row) use ($customizeLabel, $activateLabel) {
                $themeId = urlencode($row['id']);
                $editUrl = route('admin.themes.edit', ['id' => $themeId]);
                $activateUrl = route('admin.themes.activate', ['id' => $themeId]);

                $activateBtn = !$row['active']
                    ? "<form action='{$activateUrl}' method='POST' class='inline'>" . csrf_field() . "
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-600 hover:bg-brand-700 text-white transition-all'>{$activateLabel}</button>
                    </form>"
                    : "";

                return "<div class='flex items-center justify-end gap-2'>
                    <a href='{$editUrl}' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-dark-bg hover:bg-dark-hover text-white transition-all no-underline'>{$customizeLabel}</a>
                    {$activateBtn}
                </div>";
            }, 'right')
            ->enableBulkActions(route('admin.themes.bulk'), [
                'activate' => ['label' => $this->translator->trans('admin.common.activate'), 'confirm' => false],
            ], 'id')
            ->enablePagination($perPage, $page);

        foreach ($themes as $theme) {
            $tableBuilder->addRow($theme);
        }

        $html = $this->view->render('admin/themes/index', [
            'pageTitle' => $this->translator->trans('admin.modules.themes.title'),
            'activeRoute' => 'themes',
            'tableHtml' => $tableBuilder->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function add(Psr7Request $request): Psr7Response
    {
        $html = $this->view->render('admin/themes/add', [
            'pageTitle' => $this->translator->trans('admin.modules.themes.install_theme'),
            'activeRoute' => 'themes',
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        return new Psr7Response(302, ['Location' => route('admin.themes')]);
    }

    public function edit(Psr7Request $request, string $id = 'default'): Psr7Response
    {
        $html = $this->view->render('admin/themes/edit', [
            'pageTitle' => $this->translator->trans('admin.modules.themes.customize_theme') . ': ' . htmlspecialchars(urldecode($id)),
            'activeRoute' => 'themes',
            'themeId' => urldecode($id),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function update(Psr7Request $request, string $id = 'default'): Psr7Response
    {
        return new Psr7Response(302, ['Location' => route('admin.themes')]);
    }

    public function activate(Psr7Request $request, string $id = 'default'): Psr7Response
    {
        return new Psr7Response(302, ['Location' => route('admin.themes')]);
    }

    public function bulkAction(Psr7Request $request): Psr7Response
    {
        return new Psr7Response(302, ['Location' => route('admin.themes')]);
    }
}
