<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Themes\ThemeAdminService;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Table\TableBuilder;

class AdminThemeController extends AbstractAdminController
{
    public function __construct(
        private readonly ThemeAdminService $themeService,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $themes = $this->themeService->getThemes();
        if (empty($themes)) {
            $themes = [
                [
                    'id' => 'default',
                    'name' => $this->trans('admin.modules.themes.default_theme'),
                    'author' => $this->trans('admin.modules.themes.default_author'),
                    'version' => '1.0.0',
                    'active' => true,
                ],
            ];
        }

        $activeBadge = htmlspecialchars($this->trans('admin.common.active'));
        $inactiveBadge = htmlspecialchars($this->trans('admin.common.inactive'));
        $customizeLabel = htmlspecialchars($this->trans('admin.common.customize'));
        $activateLabel = htmlspecialchars($this->trans('admin.common.activate'));

        $queryParams = $request->getQueryParams();
        $perPage = $this->sanitizePerPage($queryParams['per_page'] ?? 10);
        $page = max(1, (int)($queryParams['page'] ?? 1));

        $tableBuilder = TableBuilder::create()
            ->addColumn('name', $this->trans('admin.modules.themes.name'), function($val) {
                return "<div class='flex items-center gap-2.5'>
                    <span class='w-7 h-7 rounded-lg bg-brand-600/15 text-brand-500 flex items-center justify-center text-xs'><i class='fa-solid fa-masks-theater'></i></span>
                    <span class='text-white font-bold'>" . htmlspecialchars((string)$val) . "</span>
                </div>";
            })
            ->addColumn('author', $this->trans('admin.modules.themes.author'), function($val) {
                $authorStr = (string)$val;
                if ($authorStr === '') {
                    $authorStr = $this->trans('admin.modules.themes.default_author');
                }
                return "<span class='text-dark-muted'>" . htmlspecialchars($authorStr) . "</span>";
            })
            ->addColumn('version', $this->trans('admin.modules.themes.version'), function($val) {
                return "<span class='font-mono text-xs text-dark-muted bg-dark-bg px-2 py-0.5 rounded border border-dark-border'>v" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('active', $this->trans('admin.common.status'), function($val) use ($activeBadge, $inactiveBadge) {
                return $val
                    ? "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400 uppercase'>{$activeBadge}</span>"
                    : "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-500/15 text-slate-400 uppercase'>{$inactiveBadge}</span>";
            }, 'center')
            ->addColumn('actions', $this->trans('admin.common.actions'), function($val, $row) use ($customizeLabel, $activateLabel) {
                $themeId = urlencode((string)$row['id']);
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
                'activate' => ['label' => $this->trans('admin.common.activate'), 'confirm' => false],
            ], 'id')
            ->enablePagination($perPage, $page);

        foreach ($themes as $theme) {
            $tableBuilder->addRow($theme);
        }

        return $this->responder->html('admin/themes/index', [
            'pageTitle' => $this->trans('admin.modules.themes.title'),
            'activeRoute' => 'themes',
            'tableHtml' => $tableBuilder->render(),
        ]);
    }

    public function add(Psr7Request $request): Psr7Response
    {
        return $this->responder->html('admin/themes/add', [
            'pageTitle' => $this->trans('admin.modules.themes.install_theme'),
            'activeRoute' => 'themes',
        ]);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        return $this->redirect(route('admin.themes'));
    }

    public function edit(Psr7Request $request, string $id = 'default'): Psr7Response
    {
        return $this->responder->html('admin/themes/edit', [
            'pageTitle' => $this->trans('admin.modules.themes.customize_theme') . ': ' . htmlspecialchars(urldecode($id)),
            'activeRoute' => 'themes',
            'themeId' => urldecode($id),
        ]);
    }

    public function update(Psr7Request $request, string $id = 'default'): Psr7Response
    {
        return $this->redirect(route('admin.themes'));
    }

    public function activate(Psr7Request $request, string $id = 'default'): Psr7Response
    {
        $this->themeService->activateTheme(urldecode($id));
        return $this->redirect(route('admin.themes'));
    }

    public function bulkAction(Psr7Request $request): Psr7Response
    {
        return $this->redirect(route('admin.themes'));
    }
}
