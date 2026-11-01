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
        \App\Core\I18n\UniversalCatalog::getDefaultInstance()->markExtensionInitialized();
        $viewRegistry = \App\Core\View\ViewRegistry::getDefaultInstance();
        $viewRegistry->markExtensionManaged();
        $routeCatalog = \App\Core\Routing\RouteCatalog::getDefaultInstance();
        $routeCatalog->markExtensionManaged();
        $translationRegistry = \App\Core\I18n\TranslationSourceRegistry::getDefaultInstance();
        $translationRegistry->markExtensionManaged();
        $adminNavRegistry = \App\Navigation\AdminNavigationRegistry::getDefaultInstance();
        $adminNavRegistry->markExtensionManaged();
        $container->instance(\App\Core\View\ViewRegistry::class, $viewRegistry);
        $container->instance(\App\Core\Routing\RouteCatalog::class, $routeCatalog);
        $container->instance(\App\Core\I18n\TranslationSourceRegistry::class, $translationRegistry);
        $container->instance(\App\Core\I18n\UniversalCatalog::class, \App\Core\I18n\UniversalCatalog::getDefaultInstance());
        $container->instance(\App\Navigation\AdminNavigationRegistry::class, $adminNavRegistry);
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
        $twigAdapter = $container->hasBindingOrInstance(\App\Adapters\Template\TwigTemplateAdapter::class)
            ? $container->get(\App\Adapters\Template\TwigTemplateAdapter::class)
            : new \App\Adapters\Template\TwigTemplateAdapter(debug: false, sandboxed: true);
        if ($twigAdapter instanceof \App\Adapters\Template\TwigTemplateAdapter) {
            $container->instance(\App\Adapters\Template\TwigTemplateAdapter::class, $twigAdapter);
            $container->instance(\Framework\Contracts\TemplateRendererInterface::class, $twigAdapter);
        }
        $viewResolver = $container->hasBindingOrInstance(\App\Core\View\ViewResolver::class)
            ? $container->get(\App\Core\View\ViewResolver::class)
            : new \App\Core\View\ViewResolver($viewRegistry);
        if ($viewResolver instanceof \App\Core\View\ViewResolver) {
            $container->instance(\App\Core\View\ViewResolver::class, $viewResolver);
        }
        $themeDefaults = $container->has(\App\Modules\Experience\Application\Service\ThemeDefaultsService::class)
            ? $container->get(\App\Modules\Experience\Application\Service\ThemeDefaultsService::class)
            : null;
        $container->instance(\App\View\TemplateEngine::class, new \App\View\TemplateEngine(
            themeManager: $themeManager,
            viewResolver: $viewResolver instanceof \App\Core\View\ViewResolver ? $viewResolver : null,
            twig: $twigAdapter instanceof \App\Adapters\Template\TwigTemplateAdapter ? $twigAdapter : null,
            themeDefaultsService: $themeDefaults instanceof \App\Modules\Experience\Application\Service\ThemeDefaultsService ? $themeDefaults : null
        ));

        return $snapshot;
    }
}
