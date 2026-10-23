<?php

declare(strict_types=1);

namespace App\Adapters;

use App\Adapters\Extension\AppBootCoordinatorFactory;
use App\Adapters\Extension\AppInstallerRegistryFactory;
use App\Adapters\Extension\ExtensionFeatureAvailability;
use App\Core\Container;
use App\Core\Features\FeatureAvailabilityInterface;
use App\Core\Path;
use App\Http\Router;
use Framework\Contracts\Extension\ExtensionRuntimeSnapshot;
use Framework\Contracts\Extension\ExtensionFeatureAvailabilityInterface;
use Framework\Contracts\Extension\ExtensionScope;
use Framework\Contracts\Extension\ExtensionStateRepositoryInterface;
use Framework\Contracts\RouterInterface;
use Framework\Engine\BootCoordinator;
use Framework\Engine\Installer\ContributionInstallerRegistry;

final class AppBootCoordinator
{
    private BootCoordinator $coordinator;
    private ContributionInstallerRegistry $installerRegistry;
    private ?ExtensionStateRepositoryInterface $stateRepository;

    public function __construct(
        ?string $rootDir = null,
        ?array $sourceDirs = null,
        ?ExtensionStateRepositoryInterface $stateRepository = null,
        ?ExtensionScope $scope = null,
        ?Container $container = null,
        ?RouterInterface $router = null
    ) {
        $baseDir = $rootDir ?? Path::base();
        $targetContainer = $container ?? Container::getInstance();
        $targetScope = $scope ?? ExtensionScope::global();
        $this->stateRepository = $stateRepository;

        $factory = new AppBootCoordinatorFactory($baseDir);
        $this->coordinator = $factory->createCoordinator($targetContainer, $router, $stateRepository, $targetScope, $sourceDirs);
        $this->installerRegistry = $this->coordinator->getInstallerRegistry() ?? (new AppInstallerRegistryFactory())->createRegistry($targetContainer, $router);
    }

    public function getCoordinator(): BootCoordinator
    {
        return $this->coordinator;
    }

    public function getInstallerRegistry(): ContributionInstallerRegistry
    {
        return $this->installerRegistry;
    }

    public function boot(Container $container, ?Router $router = null): ExtensionRuntimeSnapshot
    {
        $snapshot = $this->coordinator->boot($container);
        $stateRepo = $this->stateRepository;
        if ($stateRepo === null && $container->hasBindingOrInstance(ExtensionStateRepositoryInterface::class)) {
            $resolved = $container->get(ExtensionStateRepositoryInterface::class);
            if ($resolved instanceof ExtensionStateRepositoryInterface) {
                $stateRepo = $resolved;
            }
        }
        $availability = new ExtensionFeatureAvailability($this->coordinator->getCompiledSnapshot() ?? $snapshot, $stateRepo);
        $container->instance(ExtensionFeatureAvailabilityInterface::class, $availability);
        $container->instance(FeatureAvailabilityInterface::class, $availability);

        $compiledSnapshot = $this->coordinator->getCompiledSnapshot();
        $selectedTheme = $compiledSnapshot?->getSelectedTheme() ?? \App\View\Theme\ThemeManifest::BASE_ID;
        if (
            $selectedTheme === \App\View\Theme\ThemeManifest::BASE_ID
            && $stateRepo instanceof \Framework\Adapter\State\DatabaseExtensionStateStore
            && $container->hasBindingOrInstance(\App\Application\Contracts\ThemeSelectionRepositoryInterface::class)
        ) {
            $selectionRepo = $container->get(\App\Application\Contracts\ThemeSelectionRepositoryInterface::class);
            if ($selectionRepo instanceof \App\Infrastructure\Persistence\DatabaseExtensionSelectionRepository) {
                $persistedTheme = $selectionRepo->getSelectedTheme();
                if ($persistedTheme !== null && $persistedTheme !== '') {
                    $selectedTheme = $persistedTheme;
                }
            }
        }
        $selectedManifest = $compiledSnapshot?->getManifest($selectedTheme);
        $themeData = $selectedManifest?->getTheme();
        $selectedSlug = is_array($themeData) && is_string($themeData['slug'] ?? null)
            ? (string)$themeData['slug']
            : (str_starts_with($selectedTheme, 'theme_') ? substr($selectedTheme, 6) : $selectedTheme);
        $themeManager = new \App\View\ThemeManager($selectedSlug);
        $resolvedManifest = $themeManager->getThemeManifest($selectedSlug);
        if ($resolvedManifest === null) {
            $themeManager = new \App\View\ThemeManager();
        } else {
            $themeManager->setActiveTheme($resolvedManifest->slug);
        }
        $previewToken = $_GET['theme_preview'] ?? ($GLOBALS['_GET']['theme_preview'] ?? null);
        if (is_string($previewToken) && $previewToken !== '') {
            $themeManager->applyPreviewToken($previewToken);
        }
        $container->instance(\App\View\ThemeManager::class, $themeManager);
        $themeDefaults = $container->has(\App\Modules\Experience\Application\Service\ThemeDefaultsService::class)
            ? $container->get(\App\Modules\Experience\Application\Service\ThemeDefaultsService::class)
            : null;
        $container->instance(\App\View\TemplateEngine::class, new \App\View\TemplateEngine(
            themeManager: $themeManager,
            themeDefaultsService: $themeDefaults instanceof \App\Modules\Experience\Application\Service\ThemeDefaultsService ? $themeDefaults : null
        ));

        return $snapshot;
    }
}
