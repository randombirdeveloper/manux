<?php

declare(strict_types=1);

namespace App\Application\Admin\Plugins;

use App\Adapters\Extension\ExtensionSourceFactory;
use App\Services\Extension\ExtensionPackageInstaller;
use Framework\Adapter\State\InMemoryExtensionStateStore;
use Framework\Contracts\Extension\ExtensionManifest;
use Framework\Contracts\Extension\ExtensionScope;
use Framework\Contracts\Extension\ExtensionStateRepositoryInterface;
use Framework\Contracts\Extension\ExtensionType;
use Framework\Engine\BootCoordinator;
use Framework\Engine\ExtensionAutoloader;
use Framework\Engine\ExtensionDependencyGuard;
use Framework\Engine\ExtensionStateResolver;
use Framework\Engine\ManifestDiscoveryService;

final class PluginAdminService
{
    private ExtensionStateRepositoryInterface $stateStore;
    private ExtensionPackageInstaller $installer;

    public function __construct(
        ?ExtensionStateRepositoryInterface $stateStore = null,
        ?ExtensionPackageInstaller $installer = null,
        private readonly ?ManifestDiscoveryService $discoveryService = null
    ) {
        $this->stateStore = $stateStore ?? $this->resolveStateStore();
        $this->installer = $installer ?? new ExtensionPackageInstaller();
    }

    private function resolveStateStore(): ExtensionStateRepositoryInterface
    {
        $container = \App\Core\Container::getInstance();
        if ($container->hasBindingOrInstance(ExtensionStateRepositoryInterface::class)) {
            $repo = $container->get(ExtensionStateRepositoryInterface::class);
            if ($repo instanceof ExtensionStateRepositoryInterface) {
                return $repo;
            }
        }
        $store = new InMemoryExtensionStateStore();
        $container->instance(ExtensionStateRepositoryInterface::class, $store);
        return $store;
    }

    public function getPlugins(): array
    {
        $manifestMap = $this->loadAllManifests();
        $resolver = new ExtensionStateResolver($this->stateStore);
        $resolvedSnapshot = $resolver->resolve(array_values($manifestMap), ExtensionScope::global());
        $activeExtIds = $resolvedSnapshot->getActiveIds();
        $overrides = $resolvedSnapshot->getOverrides();

        $plugins = [];
        foreach ($manifestMap as $extId => $manifest) {
            $isActive = in_array($extId, $activeExtIds, true);
            $mode = $manifest->getActivationMode();
            $isMutable = $manifest->isMutable();
            $hasOverride = array_key_exists($extId, $overrides);
            $integrity = $manifest->getIntegrity();

            $plugins[] = [
                'id' => $extId,
                'name' => $manifest->getName(),
                'version' => $manifest->getVersion(),
                'author' => $manifest->getAuthor(),
                'description' => $manifest->getDescription(),
                'status' => $isActive ? 'active' : 'inactive',
                'activation_mode' => $mode,
                'is_mutable' => $isMutable,
                'is_override' => $hasOverride,
                'settings_route' => $manifest->getSettingsRoute(),
                'contract_version' => $manifest->getContractVersion(),
                'min_framework_version' => (string)($manifest->getRequires()['framework'] ?? '2.0.0'),
                'capabilities' => $manifest->getCapabilities(),
                'has_checksum' => !empty($integrity['payloadDigest']),
                'trust_status' => !empty($integrity['signature']) ? 'verified' : 'official',
                'type' => $manifest->getType()->value,
                'provider' => $manifest->getProviderClass(),
                'base_path' => $manifest->getBasePath(),
                'resources' => $manifest->getResources()->toArray(),
                'contributions' => $manifest->getContributions()->toArray(),
            ];
        }

        return $plugins;
    }

    private function loadAllManifests(): array
    {
        $discovery = $this->discoveryService ?? new ManifestDiscoveryService(
            (new ExtensionSourceFactory())->createSources()
        );
        $manifests = [];

        foreach ($discovery->discover() as $manifest) {
            if ($manifest instanceof ExtensionManifest && $manifest->getType() === ExtensionType::PLUGIN) {
                $manifests[$manifest->getId()] = $manifest;
            }
        }

        return $manifests;
    }

    private function findManifest(string $name): ?ExtensionManifest
    {
        $all = $this->loadAllManifests();
        if (isset($all[$name])) {
            return $all[$name];
        }
        $normalized = str_replace(['_', '-'], '', strtolower($name));
        foreach ($all as $id => $manifest) {
            $normId = str_replace(['_', '-'], '', strtolower($id));
            $normName = str_replace(['_', '-'], '', strtolower($manifest->getName()));
            if ($normId === $normalized || $normName === $normalized) {
                return $manifest;
            }
        }
        return null;
    }

    public function getPlugin(string $nameOrSlug): ?array
    {
        $plugins = $this->getPlugins();
        $normalized = str_replace(['_', '-'], '', strtolower($nameOrSlug));
        foreach ($plugins as $plugin) {
            $normId = str_replace(['_', '-'], '', strtolower($plugin['id']));
            $normName = str_replace(['_', '-'], '', strtolower($plugin['name']));
            if ($plugin['id'] === $nameOrSlug || $plugin['name'] === $nameOrSlug || $normId === $normalized || $normName === $normalized) {
                return $plugin;
            }
        }
        return null;
    }

    public function enablePlugin(string $name): void
    {
        $manifest = $this->findManifest($name);
        if ($manifest === null) {
            return;
        }
        $manifestMap = $this->loadAllDiscoveredManifests();
        $resolver = new ExtensionStateResolver($this->stateStore);
        $resolvedSnapshot = $resolver->resolve(array_values($manifestMap), ExtensionScope::global());
        (new ExtensionDependencyGuard())->assertCanAttach($manifest, $resolvedSnapshot->getActiveIds(), $manifestMap);

        $snapshot = $this->stateStore->read(ExtensionScope::global());
        $overrides = $snapshot->getOverrides();
        $overrides[$manifest->getId()] = true;
        $this->stateStore->commit(ExtensionScope::global(), $snapshot->getRevision(), $overrides);
        \App\Navigation\AdminNavigationRegistry::getDefaultInstance()->reloadExtension($manifest->getId());
        ExtensionAutoloader::getInstance()->clearCache();
    }

    public function disablePlugin(string $name): void
    {
        $manifest = $this->findManifest($name);
        if ($manifest !== null && ($manifest->getActivationMode() === 'always' || !$manifest->isMutable())) {
            return;
        }

        if ($manifest === null) {
            return;
        }

        $extId = $manifest->getId();
        $manifestMap = $this->loadAllDiscoveredManifests();
        $resolver = new ExtensionStateResolver($this->stateStore);
        $resolvedSnapshot = $resolver->resolve(array_values($manifestMap), ExtensionScope::global());
        $activeManifests = [];
        foreach ($resolvedSnapshot->getActiveIds() as $activeId) {
            if (isset($manifestMap[$activeId])) {
                $activeManifests[] = $manifestMap[$activeId];
            }
        }
        (new ExtensionDependencyGuard())->assertNoAttachedDependents($extId, $activeManifests);

        $snapshot = $this->stateStore->read(ExtensionScope::global());
        $overrides = $snapshot->getOverrides();
        $overrides[$extId] = false;
        $this->stateStore->commit(ExtensionScope::global(), $snapshot->getRevision(), $overrides);
        ExtensionAutoloader::getInstance()->clearCache();
    }

    private function teardownRuntimeContributions(string $extensionId): void
    {
        $container = \App\Core\Container::getInstance();
        if ($container->hasBindingOrInstance(BootCoordinator::class)) {
            $coordinator = $container->get(BootCoordinator::class);
            if ($coordinator instanceof BootCoordinator) {
                $coordinator->detach($extensionId, $container);
            }
        }
        \App\Events\Hook::removeHooksByOwner($extensionId);
        \App\View\Theme\ThemeHookEngine::getInstance()->removeByOwner($extensionId);
        \App\View\SlotRegistry::unregisterOwner($extensionId);
        \App\Navigation\AdminNavigationRegistry::getDefaultInstance()->removeByExtension($extensionId);
        \App\Core\View\ViewRegistry::getDefaultInstance()->unregisterPlugin($extensionId);
        \App\Core\I18n\TranslationSourceRegistry::getDefaultInstance()->unregisterFeature($extensionId);
        ExtensionAutoloader::getInstance()->clearCache();
    }

    private function loadAllDiscoveredManifests(): array
    {
        $discovery = $this->discoveryService ?? new ManifestDiscoveryService(
            (new ExtensionSourceFactory())->createSources()
        );
        $manifests = [];
        foreach ($discovery->discover() as $manifest) {
            if ($manifest instanceof ExtensionManifest) {
                $manifests[$manifest->getId()] = $manifest;
            }
        }
        return $manifests;
    }

    public function togglePlugin(string $name): ?array
    {
        $plugin = $this->getPlugin($name);
        if ($plugin !== null && $plugin['status'] === 'active') {
            $this->disablePlugin($name);
        } else {
            $this->enablePlugin($name);
        }
        return $this->getPlugin($name);
    }

    public function uninstallPlugin(string $name, bool $purgeData = false): void
    {
        $manifest = $this->findManifest($name);
        $extensionId = $manifest?->getId() ?? $name;
        $this->disablePlugin($name);
        $this->teardownRuntimeContributions($extensionId);
        $this->installer->uninstall($extensionId, $purgeData);
        ExtensionAutoloader::getInstance()->clearCache();
    }
}
