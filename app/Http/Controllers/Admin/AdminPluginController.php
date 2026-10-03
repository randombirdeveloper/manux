<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Plugins\PluginAdminService;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Table\TableBuilder;

class AdminPluginController extends AbstractAdminController
{
    public function __construct(
        private readonly PluginAdminService $pluginService,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $plugins = $this->pluginService->getPlugins();

        $activeBadge = sanitize($this->trans('admin.common.active'));
        $disabledBadge = sanitize($this->trans('admin.common.disabled'));
        $enableLabel = sanitize($this->trans('admin.modules.plugins.enable'));
        $disableLabel = sanitize($this->trans('admin.modules.plugins.disable'));
        $settingsLabel = sanitize($this->trans('admin.common.settings'));
        $uninstallLabel = sanitize($this->trans('admin.modules.plugins.uninstall'));
        $confirmUninstall = sanitize($this->trans('admin.modules.plugins.confirm_uninstall'));

        $queryParams = $request->getQueryParams();
        $perPage = $this->sanitizePerPage($queryParams['per_page'] ?? 10);
        $page = max(1, (int)($queryParams['page'] ?? 1));

        $totalPlugins = count($plugins);
        $activePlugins = count(array_filter($plugins, fn($p) => $p['status'] === 'active'));
        $disabledPlugins = $totalPlugins - $activePlugins;

        $tableBuilder = TableBuilder::create()
            ->addStatCard($this->trans('admin.modules.plugins.installed_plugins'), $totalPlugins, 'fa-puzzle-piece', 'brand')
            ->addStatCard($this->trans('admin.modules.plugins.active_plugins'), $activePlugins, 'fa-circle-check', 'emerald')
            ->addStatCard($this->trans('admin.modules.plugins.disabled_plugins'), $disabledPlugins, 'fa-circle-pause', 'amber')
            ->addColumn('name', $this->trans('admin.modules.plugins.name'), function($val) {
                return "<div class='flex items-center gap-2.5'>
                    <span class='w-7 h-7 rounded-lg bg-brand-600/15 text-brand-500 flex items-center justify-center text-xs'><i class='fa-solid fa-puzzle-piece'></i></span>
                    <span class='text-white font-bold'>" . sanitize((string)$val) . "</span>
                </div>";
            })
            ->addColumn('version', $this->trans('admin.modules.plugins.version'), function($val) {
                return "<span class='font-mono text-xs text-dark-muted bg-dark-bg px-2 py-0.5 rounded border border-dark-border'>v" . sanitize((string)$val) . "</span>";
            })
            ->addColumn('author', $this->trans('admin.modules.plugins.author'), function($val) {
                return "<span class='text-dark-muted'>" . sanitize((string)$val) . "</span>";
            })
            ->addColumn('capabilities', $this->trans('plugins.capabilities_label'), function($val, $row) {
                $caps = (array)($row['capabilities'] ?? []);
                if (empty($caps)) {
                    return "<span class='text-xs text-dark-muted'>—</span>";
                }
                $badges = [];
                foreach ($caps as $cap) {
                    $color = sanitize((string)($cap['badge_color'] ?? 'bg-dark-bg text-dark-muted border-dark-border'));
                    $label = sanitize((string)($cap['label'] ?? ''));
                    $badges[] = "<span class='px-2 py-0.5 rounded text-[10px] font-medium border {$color}'>{$label}</span>";
                }
                return "<div class='flex flex-wrap gap-1'>" . implode('', $badges) . "</div>";
            })
            ->addColumn('status', $this->trans('admin.common.status'), function($val) use ($activeBadge, $disabledBadge) {
                return $val === 'active'
                    ? "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400 uppercase'>{$activeBadge}</span>"
                    : "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-500/15 text-rose-400 uppercase'>{$disabledBadge}</span>";
            }, 'center')
            ->addColumn('actions', $this->trans('admin.common.actions'), function($val, $row) use ($enableLabel, $disableLabel, $settingsLabel, $uninstallLabel, $confirmUninstall) {
                $toggleText = $row['status'] === 'active' ? $disableLabel : $enableLabel;
                $toggleColor = $row['status'] === 'active' ? 'bg-rose-600/20 text-rose-400 hover:bg-rose-600' : 'bg-emerald-600/20 text-emerald-400 hover:bg-emerald-600';
                $pluginId = urlencode($row['id']);
                $editUrl = !empty($row['settings_route']) ? route((string)$row['settings_route']) : route('admin.plugins.edit', ['id' => $pluginId]);
                $toggleUrl = route('admin.plugins.toggle', ['id' => $pluginId]);
                $uninstallUrl = route('admin.plugins.uninstall', ['id' => $pluginId]);

                $settingsLink = $row['status'] === 'active'
                    ? "<a href='{$editUrl}' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-dark-bg hover:bg-dark-hover text-white transition-all no-underline'>{$settingsLabel}</a>"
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
                'enable' => ['label' => $this->trans('admin.modules.plugins.enable'), 'confirm' => false],
                'disable' => ['label' => $this->trans('admin.modules.plugins.disable'), 'confirm' => false],
                'uninstall' => ['label' => $this->trans('admin.modules.plugins.uninstall'), 'confirm' => true],
            ], 'id')
            ->enablePagination($perPage, $page);

        foreach ($plugins as $plugin) {
            $tableBuilder->addRow($plugin);
        }

        return $this->render('admin/plugins/index', [
            'pageTitle' => $this->trans('admin.modules.plugins.title'),
            'activeRoute' => 'plugins',
            'tableHtml' => $tableBuilder->render(),
        ]);
    }

    public function add(Psr7Request $request): Psr7Response
    {
        if ($request->getMethod() === 'POST') {
            $files = $_FILES;
            if (!empty($files)) {
                $dangerous = ['php', 'phtml', 'php3', 'php4', 'php5', 'phar', 'inc', 'sh', 'bash', 'exe', 'cgi', 'pl', 'htaccess'];
                foreach ($files as $file) {
                    $name = is_array($file['name']) ? (string)$file['name'][0] : (string)($file['name'] ?? '');
                    $size = is_array($file['size']) ? (int)$file['size'][0] : (int)($file['size'] ?? 0);
                    $parts = explode('.', strtolower($name));
                    foreach ($parts as $p) {
                        if (in_array($p, $dangerous, true)) {
                            return new Psr7Response(422, ['Content-Type' => 'application/json'], (string)json_encode(['error' => $this->trans('admin.modules.plugins.error_dangerous_extension')]));
                        }
                    }
                    if ($size > 10 * 1024 * 1024) {
                        return new Psr7Response(413, ['Content-Type' => 'application/json'], (string)json_encode(['error' => $this->trans('admin.modules.plugins.error_file_too_large')]));
                    }
                }
            }
            $this->flashSuccess($this->trans('admin.common.success'));
            return $this->redirect(route('admin.plugins'));
        }

        return $this->render('admin/plugins/add', [
            'pageTitle' => $this->trans('admin.modules.plugins.install_plugin'),
            'activeRoute' => 'plugins',
        ]);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $this->flashSuccess($this->trans('admin.common.success'));
        return $this->redirect(route('admin.plugins'));
    }

    public function edit(Psr7Request $request, string $id): Psr7Response
    {
        $pluginId = urldecode($id);
        $plugin = $this->pluginService->getPlugin($pluginId);
        $isEnabled = $plugin !== null ? ($plugin['status'] === 'active') : true;

        return $this->render('admin/plugins/edit', [
            'pageTitle' => $this->trans('admin.modules.plugins.plugin_settings') . ': ' . sanitize($plugin['name'] ?? $pluginId),
            'activeRoute' => 'plugins',
            'pluginId' => $pluginId,
            'isEnabled' => $isEnabled,
            'plugin' => $plugin,
        ]);
    }

    public function update(Psr7Request $request, string $id): Psr7Response
    {
        $pluginId = urldecode($id);
        $body = $this->getRequestBody($request);

        $isEnabled = isset($body['is_enabled']) && ($body['is_enabled'] === '1' || $body['is_enabled'] === 'on' || $body['is_enabled'] === true);
        if ($isEnabled) {
            $this->pluginService->enablePlugin($pluginId);
        } else {
            $this->pluginService->disablePlugin($pluginId);
        }

        $this->flashSuccess($this->trans('admin.common.success'));
        return $this->redirect(route('admin.plugins'));
    }

    public function toggle(Psr7Request $request, string $id): Psr7Response
    {
        $pluginId = urldecode($id);
        $this->pluginService->togglePlugin($pluginId);
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.plugins'));
    }

    public function uninstall(Psr7Request $request, string $id): Psr7Response
    {
        $pluginId = urldecode($id);
        $this->pluginService->uninstallPlugin($pluginId);
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.plugins'));
    }

    public function bulkAction(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $action = (string)($body['bulk_action'] ?? $body['action'] ?? '');
        $ids = (array)($body['selected_ids'] ?? $body['ids'] ?? []);

        if (empty($ids) || empty($action)) {
            $this->flashError($this->trans('admin.common.no_records_found'));
            return $this->redirect(route('admin.plugins'));
        }

        foreach ($ids as $id) {
            $pluginId = urldecode((string)$id);
            if ($action === 'enable') {
                $this->pluginService->enablePlugin($pluginId);
            } elseif ($action === 'disable' || $action === 'uninstall') {
                $this->pluginService->disablePlugin($pluginId);
            }
        }

        $this->flashSuccess($this->trans('admin.common.success'));
        return $this->redirect(route('admin.plugins'));
    }
}
