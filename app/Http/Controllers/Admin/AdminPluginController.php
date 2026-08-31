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
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->pluginManager = $pluginManager ?? app(PluginManager::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $loaded = $this->pluginManager->getLoadedPlugins();
        $plugins = [];
        foreach ($loaded as $p) {
            $version = (is_object($p) && method_exists($p, 'getVersion')) ? (string)$p->getVersion() : '1.0.0';
            $author = (is_object($p) && method_exists($p, 'getAuthor')) ? (string)$p->getAuthor() : 'Forum Team';
            $name = (is_object($p) && method_exists($p, 'getName')) ? (string)$p->getName() : (string)$p;
            $status = $this->pluginManager->isAttached($name) ? 'active' : 'inactive';
            $plugins[] = [
                'id' => $name,
                'name' => $name,
                'version' => $version,
                'author' => $author,
                'status' => $status,
            ];
        }

        $activeBadge = htmlspecialchars($this->translator->trans('admin.common.active'));
        $inactiveBadge = htmlspecialchars($this->translator->trans('admin.common.inactive'));
        $enableLabel = htmlspecialchars($this->translator->trans('admin.modules.plugins.enable'));
        $disableLabel = htmlspecialchars($this->translator->trans('admin.modules.plugins.disable'));
        $settingsLabel = htmlspecialchars($this->translator->trans('admin.common.settings'));
        $uninstallLabel = htmlspecialchars($this->translator->trans('admin.modules.plugins.uninstall'));
        $confirmUninstall = htmlspecialchars($this->translator->trans('admin.modules.plugins.confirm_uninstall'));

        $queryParams = $request->getQueryParams();
        $perPage = (int)($queryParams['per_page'] ?? 10);
        $page = (int)($queryParams['page'] ?? 1);

        $totalPlugins = count($plugins);
        $activePlugins = count(array_filter($plugins, fn($p) => !empty($p['is_enabled'])));
        $disabledPlugins = $totalPlugins - $activePlugins;

        $tableBuilder = TableBuilder::create()
            ->addStatCard('Yüklü Eklentiler', $totalPlugins, 'fa-puzzle-piece', 'brand')
            ->addStatCard('Aktif Eklenti', $activePlugins, 'fa-circle-check', 'emerald')
            ->addStatCard('Devre Dışı', $disabledPlugins, 'fa-circle-pause', 'amber')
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
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function($val, $row) use ($enableLabel, $disableLabel, $settingsLabel, $uninstallLabel, $confirmUninstall) {
                $toggleText = $row['status'] === 'active' ? $disableLabel : $enableLabel;
                $toggleColor = $row['status'] === 'active' ? 'bg-rose-600/20 text-rose-400 hover:bg-rose-600' : 'bg-emerald-600/20 text-emerald-400 hover:bg-emerald-600';
                $pluginId = urlencode($row['id']);
                $editUrl = route('admin.plugins.edit', ['id' => $pluginId]);
                $toggleUrl = route('admin.plugins.toggle', ['id' => $pluginId]);
                $uninstallUrl = route('admin.plugins.uninstall', ['id' => $pluginId]);

                $settingsLink = $row['status'] === 'active'
                    ? "<a href='{$editUrl}' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-dark-bg hover:bg-dark-hover text-white transition-all'>{$settingsLabel}</a>"
                    : "";

                return "<div class='flex items-center justify-end gap-2'>
                    {$settingsLink}
                    <form action='{$toggleUrl}' method='POST' class='inline'>" . csrf_field() . "
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold {$toggleColor} hover:text-white transition-all'>{$toggleText}</button>
                    </form>
                    <form action='{$uninstallUrl}' method='POST' class='inline' data-confirm='{$confirmUninstall}' " . confirmation_dataset($uninstallUrl, 'DELETE') . ">" . csrf_field() . "
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white transition-all'>{$uninstallLabel}</button>
                    </form>
                </div>";
            }, 'right')
            ->enableBulkActions(route('admin.plugins.bulk'), [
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

    public function add(Psr7Request $request): Psr7Response
    {
        $html = $this->view->render('admin/plugins/add', [
            'pageTitle' => $this->translator->trans('admin.modules.plugins.install_plugin'),
            'activeRoute' => 'plugins',
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        return new Psr7Response(302, ['Location' => route('admin.plugins')]);
    }

    public function edit(Psr7Request $request, string $id): Psr7Response
    {
        $html = $this->view->render('admin/plugins/edit', [
            'pageTitle' => $this->translator->trans('admin.modules.plugins.plugin_settings') . ': ' . htmlspecialchars(urldecode($id)),
            'activeRoute' => 'plugins',
            'pluginId' => urldecode($id),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function update(Psr7Request $request, string $id): Psr7Response
    {
        return new Psr7Response(302, ['Location' => route('admin.plugins')]);
    }

    public function toggle(Psr7Request $request, string $id): Psr7Response
    {
        $pluginId = urldecode($id);
        if ($this->pluginManager->isAttached($pluginId)) {
            $this->pluginManager->detachPlugin($pluginId);
        } else {
            $this->pluginManager->loadPlugins();
            $this->pluginManager->bootPlugins();
        }

        return new Psr7Response(302, ['Location' => route('admin.plugins')]);
    }

    public function uninstall(Psr7Request $request, string $id): Psr7Response
    {
        $pluginId = urldecode($id);
        $this->pluginManager->detachPlugin($pluginId);

        return new Psr7Response(302, ['Location' => route('admin.plugins')]);
    }

    public function bulkAction(Psr7Request $request): Psr7Response
    {
        return new Psr7Response(302, ['Location' => route('admin.plugins')]);
    }
}
