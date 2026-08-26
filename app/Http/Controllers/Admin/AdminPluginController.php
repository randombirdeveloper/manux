<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Plugins\PluginManager;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminPluginController
{
    private TemplateEngine $view;
    private Translator $translator;
    private PluginManager $pluginManager;

    public function __construct(?TemplateEngine $view = null, ?Translator $translator = null, ?PluginManager $pluginManager = null)
    {
        $this->view = $view ?? new TemplateEngine();
        $this->translator = $translator ?? new Translator();
        $this->pluginManager = $pluginManager ?? new PluginManager();
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $loaded = $this->pluginManager->getLoadedPlugins();
        $plugins = [];
        foreach ($loaded as $p) {
            $plugins[] = [
                'id' => $p->getName(),
                'name' => $p->getName(),
                'version' => method_exists($p, 'getVersion') ? $p->getVersion() : '1.0.0',
                'author' => method_exists($p, 'getAuthor') ? $p->getAuthor() : 'Forum Team',
                'status' => 'active',
            ];
        }

        if (empty($plugins)) {
            $plugins = [
                ['id' => 'sample_announcement', 'name' => 'Sample Announcement Plugin', 'version' => '1.0.0', 'author' => 'Forum Team', 'status' => 'active'],
                ['id' => 'seo_meta_optimizer', 'name' => 'SEO Meta Optimizer', 'version' => '1.2.0', 'author' => 'Forum Team', 'status' => 'active'],
                ['id' => 'spam_antibot_guard', 'name' => 'Spam AntiBot Guard', 'version' => '2.0.1', 'author' => 'Security Co', 'status' => 'active'],
                ['id' => 'meilisearch_driver', 'name' => 'Meilisearch Driver', 'version' => '1.0.0', 'author' => 'Search Inc', 'status' => 'inactive'],
            ];
        }

        $activeBadge = htmlspecialchars($this->translator->trans('admin.common.active'));
        $inactiveBadge = htmlspecialchars($this->translator->trans('admin.common.inactive'));
        $enableLabel = htmlspecialchars($this->translator->trans('admin.modules.plugins.enable'));
        $disableLabel = htmlspecialchars($this->translator->trans('admin.modules.plugins.disable'));
        $settingsLabel = htmlspecialchars($this->translator->trans('admin.common.settings'));

        $queryParams = $request->getQueryParams();
        $perPage = (int)($queryParams['per_page'] ?? 10);
        $page = (int)($queryParams['page'] ?? 1);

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
            ->addColumn('status', $this->translator->trans('admin.common.status'), function($val) use ($activeBadge, $inactiveBadge) {
                return $val === 'active'
                    ? "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400 uppercase'>{$activeBadge}</span>"
                    : "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-500/15 text-rose-400 uppercase'>{$inactiveBadge}</span>";
            }, 'center')
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function($val, $row) use ($enableLabel, $disableLabel, $settingsLabel) {
                $toggleText = $row['status'] === 'active' ? $disableLabel : $enableLabel;
                $toggleColor = $row['status'] === 'active' ? 'bg-rose-600/20 text-rose-400 hover:bg-rose-600' : 'bg-emerald-600/20 text-emerald-400 hover:bg-emerald-600';
                return "<div class='flex justify-end gap-2'>
                    <button type='button' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-dark-bg hover:bg-dark-hover text-white transition-all'>{$settingsLabel}</button>
                    <button type='button' class='px-3 py-1.5 rounded-lg text-xs font-semibold {$toggleColor} hover:text-white transition-all'>{$toggleText}</button>
                </div>";
            }, 'right')
            ->enableBulkActions(route('admin.plugins'), [
                'enable' => ['label' => $this->translator->trans('admin.modules.plugins.enable'), 'confirm' => false],
                'disable' => ['label' => $this->translator->trans('admin.modules.plugins.disable'), 'confirm' => false],
                'uninstall' => ['label' => $this->translator->trans('admin.modules.plugins.uninstall'), 'confirm' => true],
            ], 'id')
            ->enablePagination($perPage, $page);

        foreach ($plugins as $plugin) {
            $tableBuilder->addRow($plugin);
        }

        $html = $this->view->render('admin/plugins/index', [
            'pageTitle' => $this->translator->trans('admin.modules.plugins.title'),
            'activeRoute' => 'plugins',
            'tableHtml' => $tableBuilder->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function enable(Psr7Request $request): Psr7Response
    {
        $body = $request->getParsedBody() ?? [];
        $name = (string)($body['id'] ?? $request->getQueryParams()['id'] ?? '');
        if ($name !== '') {
            $this->pluginManager->enablePlugin($name);
        }
        return new Psr7Response(302, ['Location' => route('admin.plugins')]);
    }

    public function disable(Psr7Request $request): Psr7Response
    {
        $body = $request->getParsedBody() ?? [];
        $name = (string)($body['id'] ?? $request->getQueryParams()['id'] ?? '');
        if ($name !== '') {
            $this->pluginManager->disablePlugin($name);
        }
        return new Psr7Response(302, ['Location' => route('admin.plugins')]);
    }

    public function uninstall(Psr7Request $request): Psr7Response
    {
        $body = $request->getParsedBody() ?? [];
        $name = (string)($body['id'] ?? $request->getQueryParams()['id'] ?? '');
        if ($name !== '') {
            $this->pluginManager->disablePlugin($name);
        }
        return new Psr7Response(302, ['Location' => route('admin.plugins')]);
    }

    public function bulkAction(Psr7Request $request): Psr7Response
    {
        $body = $request->getParsedBody() ?? [];
        $action = (string)($body['bulk_action'] ?? '');
        $ids = (array)($body['selected_ids'] ?? []);

        foreach ($ids as $pluginName) {
            $name = (string)$pluginName;
            if ($action === 'enable') {
                $this->pluginManager->enablePlugin($name);
            } elseif ($action === 'disable' || $action === 'uninstall') {
                $this->pluginManager->disablePlugin($name);
            }
        }
        return new Psr7Response(302, ['Location' => route('admin.plugins')]);
    }
}
