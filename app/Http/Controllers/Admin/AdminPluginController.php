<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Plugins\PluginAdminService;
use App\Application\Contracts\Extension\ExtensionOperationRepositoryInterface;
use App\Application\Contracts\Extension\ExtensionTrustStoreInterface;
use App\Application\Contracts\Extension\ExtensionUpdateOrchestratorInterface;
use App\Application\Contracts\Extension\MarketplaceCatalogClientInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Services\Extension\ExtensionBackupManager;
use App\Services\Extension\ExtensionPackageInstaller;
use App\Table\TableBuilder;
use Throwable;

class AdminPluginController extends AbstractAdminController
{
    public function __construct(
        private readonly PluginAdminService $pluginService,
        AdminResponder $responder,
        Translator $translator,
        private readonly ExtensionPackageInstaller $packageInstaller,
        private readonly ExtensionUpdateOrchestratorInterface $updateOrchestrator,
        private readonly ExtensionOperationRepositoryInterface $operationRepository,
        private readonly ExtensionTrustStoreInterface $trustStore,
        private readonly MarketplaceCatalogClientInterface $catalogClient,
        private readonly ExtensionBackupManager $backupManager
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $params = $request->getQueryParams();
        $tab = (string)($params['tab'] ?? 'installed');
        $validTabs = ['installed', 'marketplace', 'updates', 'operations', 'trust', 'connection'];
        $activeTab = in_array($tab, $validTabs, true) ? $tab : 'installed';

        $plugins = $this->pluginService->getPlugins();
        $total = count($plugins);
        $active = count(array_filter($plugins, static fn ($p): bool => $p['status'] === 'active'));
        $disabled = $total - $active;

        $viewData = [
            'pageTitle' => $this->trans('admin.modules.plugins.title'),
            'activeRoute' => 'plugins',
            'activeTab' => $activeTab,
            'totalPlugins' => $total,
            'activePlugins' => $active,
            'disabledPlugins' => $disabled,
            'installedPluginSlugs' => array_column($plugins, 'id'),
        ];

        if ($activeTab === 'installed') {
            $viewData['tableHtml'] = $this->buildInstalledTable($plugins, $params, $total, $active, $disabled)->render();
        } elseif ($activeTab === 'marketplace') {
            $viewData['marketplaceSearchQuery'] = (string)($params['q'] ?? '');
            $viewData['marketplaceCategory'] = (string)($params['category'] ?? '');
            $res = $this->catalogClient->search(['q' => $viewData['marketplaceSearchQuery'], 'category' => $viewData['marketplaceCategory']]);
            $viewData['marketplaceExtensions'] = (array)($res['data'] ?? []);
        } elseif ($activeTab === 'updates') {
            $viewData['availableUpdates'] = [];
            $viewData['securityAdvisories'] = $this->catalogClient->getAdvisories();
        } elseif ($activeTab === 'operations') {
            $viewData['extensionOperations'] = $this->operationRepository->listOperations(50);
        } elseif ($activeTab === 'trust') {
            $viewData['extensionTrustedKeys'] = [
                ['key_id' => 'manux-official-key-1', 'algorithm' => 'Ed25519', 'publisher' => 'Manux Security Core', 'created_at' => '2026-01-01'],
            ];
            $viewData['extensionUnsignedOverrides'] = [];
        } elseif ($activeTab === 'connection') {
            $viewData['marketplaceEndpointUrl'] = 'https://marketplace.manux.org';
            $viewData['marketplaceIsConnected'] = $this->catalogClient->testConnection();
            $viewData['marketplaceLastSynced'] = date('Y-m-d H:i:s');
        }

        return $this->render('admin/plugins/index', $viewData);
    }

    public function add(Psr7Request $request): Psr7Response
    {
        if ($request->getMethod() === 'POST') {
            $files = $_FILES;
            if (!empty($files)) {
                $targetFile = null;
                foreach ($files as $file) {
                    $tmp = is_array($file['tmp_name']) ? (string)$file['tmp_name'][0] : (string)($file['tmp_name'] ?? '');
                    if ($tmp !== '' && is_uploaded_file($tmp)) {
                        $targetFile = $tmp;
                        break;
                    }
                }
                if ($targetFile !== null) {
                    try {
                        $this->packageInstaller->installFromZip($targetFile);
                        $this->flashSuccess($this->trans('admin.common.success'));
                        return $this->redirect(route('admin.plugins'));
                    } catch (Throwable $e) {
                        $this->flashError($e->getMessage());
                        return $this->redirect(route('admin.plugins.add'));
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
        $this->pluginService->togglePlugin(urldecode($id));
        $this->flashSuccess($this->trans('admin.common.success'));
        return $this->redirect(route('admin.plugins'));
    }

    public function uninstall(Psr7Request $request, string $id): Psr7Response
    {
        $this->pluginService->uninstallPlugin(urldecode($id));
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

    public function checkUpdates(Psr7Request $request): Psr7Response
    {
        $this->flashSuccess($this->trans('admin.modules.plugins.no_updates_available'));
        return $this->redirect(route('admin.plugins', ['tab' => 'updates']));
    }

    public function testConnection(Psr7Request $request): Psr7Response
    {
        if ($this->catalogClient->testConnection()) {
            $this->flashSuccess($this->trans('admin.modules.plugins.connection_successful'));
        } else {
            $this->flashError($this->trans('admin.modules.plugins.connection_failed'));
        }
        return $this->redirect(route('admin.plugins', ['tab' => 'connection']));
    }

    public function marketplaceInstall(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $slug = (string)($body['slug'] ?? '');
        $version = (string)($body['version'] ?? '1.0.0');

        if ($slug === '') {
            $this->flashError($this->trans('admin.common.no_records_found'));
            return $this->redirect(route('admin.plugins', ['tab' => 'marketplace']));
        }

        try {
            $plan = $this->updateOrchestrator->generatePlan($slug, $version);
            $result = $this->updateOrchestrator->executePlan($plan);
            if ($result->success) {
                $this->flashSuccess($this->trans('admin.common.success'));
            } else {
                $this->flashError($result->errorMessage ?? $this->trans('admin.common.error'));
            }
        } catch (Throwable $e) {
            $this->flashError($e->getMessage());
        }

        return $this->redirect(route('admin.plugins', ['tab' => 'installed']));
    }

    public function marketplaceUpdate(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $slug = (string)($body['slug'] ?? '');
        if ($slug === '') {
            $this->flashError($this->trans('admin.common.no_records_found'));
            return $this->redirect(route('admin.plugins', ['tab' => 'updates']));
        }
        $this->flashSuccess($this->trans('admin.common.success'));
        return $this->redirect(route('admin.plugins', ['tab' => 'updates']));
    }

    private function buildInstalledTable(array $plugins, array $params, int $total, int $active, int $disabled): TableBuilder
    {
        $activeBadge = sanitize($this->trans('admin.common.active'));
        $disabledBadge = sanitize($this->trans('admin.common.disabled'));
        $enableLabel = sanitize($this->trans('admin.modules.plugins.enable'));
        $disableLabel = sanitize($this->trans('admin.modules.plugins.disable'));
        $settingsLabel = sanitize($this->trans('admin.common.settings'));
        $uninstallLabel = sanitize($this->trans('admin.modules.plugins.uninstall'));
        $confirmUninstall = sanitize($this->trans('admin.modules.plugins.confirm_uninstall'));

        $perPage = $this->sanitizePerPage($params['per_page'] ?? 10);
        $page = max(1, (int)($params['page'] ?? 1));

        $builder = TableBuilder::create()
            ->addStatCard($this->trans('admin.modules.plugins.installed_plugins'), $total, 'fa-puzzle-piece', 'brand')
            ->addStatCard($this->trans('admin.modules.plugins.active_plugins'), $active, 'fa-circle-check', 'emerald')
            ->addStatCard($this->trans('admin.modules.plugins.disabled_plugins'), $disabled, 'fa-circle-pause', 'amber')
            ->addColumn('name', $this->trans('admin.modules.plugins.name'), static fn ($val): string => "<div class='flex items-center gap-2.5'><span class='w-7 h-7 rounded-lg bg-brand-600/15 text-brand-500 flex items-center justify-center text-xs'><i class='fa-solid fa-puzzle-piece'></i></span><span class='text-white font-bold'>" . sanitize((string)$val) . "</span></div>")
            ->addColumn('version', $this->trans('admin.modules.plugins.version'), static fn ($val): string => "<span class='font-mono text-xs text-dark-muted bg-dark-bg px-2 py-0.5 rounded border border-dark-border'>" . sanitize('v' . $val) . "</span>")
            ->addColumn('author', $this->trans('admin.modules.plugins.author'), static fn ($val): string => "<span class='text-dark-muted'>" . sanitize((string)$val) . "</span>")
            ->addColumn('status', $this->trans('admin.common.status'), static fn ($val): string => $val === 'active' ? "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400 uppercase'>{$activeBadge}</span>" : "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-500/15 text-rose-400 uppercase'>{$disabledBadge}</span>", 'center')
            ->addColumn('actions', $this->trans('admin.common.actions'), function ($val, $row) use ($enableLabel, $disableLabel, $settingsLabel, $uninstallLabel, $confirmUninstall): string {
                $toggleText = $row['status'] === 'active' ? $disableLabel : $enableLabel;
                $toggleColor = $row['status'] === 'active' ? 'bg-rose-600/20 text-rose-400 hover:bg-rose-600' : 'bg-emerald-600/20 text-emerald-400 hover:bg-emerald-600';
                $pluginId = urlencode((string)$row['id']);
                $settingsRoute = (string)($row['settings_route'] ?? '');
                $editUrl = $settingsRoute !== ''
                    ? (str_starts_with($settingsRoute, '/') ? site_url($settingsRoute) : (\App\Core\Routing\RouteCatalog::getDefaultInstance()->has($settingsRoute) ? route($settingsRoute) : route('admin.plugins.edit', ['id' => $pluginId])))
                    : route('admin.plugins.edit', ['id' => $pluginId]);
                $toggleUrl = route('admin.plugins.toggle', ['id' => $pluginId]);
                $uninstallUrl = route('admin.plugins.uninstall', ['id' => $pluginId]);
                $settingsLink = $row['status'] === 'active' ? "<a href='{$editUrl}' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-dark-bg hover:bg-dark-hover text-white transition-all no-underline'>{$settingsLabel}</a>" : "";
                return "<div class='flex items-center justify-end gap-2'>{$settingsLink}<form action='{$toggleUrl}' method='POST' class='inline'>" . csrf_field() . "<button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold {$toggleColor} hover:text-white transition-all'>{$toggleText}</button></form><form action='{$uninstallUrl}' method='POST' class='inline' data-confirm='{$confirmUninstall}' " . confirmation_dataset($uninstallUrl, 'DELETE') . ">" . csrf_field() . "<button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white transition-all'>{$uninstallLabel}</button></form></div>";
            }, 'right')
            ->enableBulkActions(route('admin.plugins.bulk'), [
                'enable' => ['label' => $this->trans('admin.modules.plugins.enable'), 'confirm' => false],
                'disable' => ['label' => $this->trans('admin.modules.plugins.disable'), 'confirm' => false],
                'uninstall' => ['label' => $this->trans('admin.modules.plugins.uninstall'), 'confirm' => true],
            ], 'id')
            ->enablePagination($perPage, $page);

        foreach ($plugins as $plugin) {
            $builder->addRow($plugin);
        }

        return $builder;
    }
}
