<?php

declare(strict_types=1);

namespace App\Providers;

use App\Adapters\Template\TwigTemplateAdapter;
use App\Application\Contracts\ThemeMarketplaceProviderInterface;
use App\Application\Contracts\HttpClientInterface;
use App\Core\Container;
use App\Core\ServiceProvider;
use App\Core\View\ViewRegistry;
use App\Core\View\ViewResolver;
use App\I18n\DateTimeFormatterInterface;
use App\I18n\IntlDateTimeFormatterAdapter;
use App\I18n\Translator;
use App\Modules\Experience\Application\Service\ThemeDefaultsService;
use App\Modules\Operations\Domain\Repository\LocalizationPolicyRepositoryInterface;
use App\Services\ThemeResolutionService;
use App\Settings\SettingsSchemaManager;
use App\View\Components\ComponentRegistry;
use App\View\TemplateEngine;
use App\View\Theme\ThemeMarketplaceClient;
use App\View\ThemeManager;
use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use Framework\Contracts\TemplateRendererInterface;

final class PresentationServiceProvider extends ServiceProvider implements ExtensionProviderInterface
{
    private static ?TwigTemplateAdapter $sharedTwig = null;

    public function register(?RegistrationContext $context = null): void
    {
        if ($context instanceof Container) {
            $this->container = $context;
        }

        $this->container->singleton(ComponentRegistry::class, function () {
            return ComponentRegistry::getInstance();
        });

        $this->container?->singleton(TwigTemplateAdapter::class, function () {
            return self::$sharedTwig ??= new TwigTemplateAdapter(debug: false, sandboxed: true);
        });

        $this->container?->singleton(TemplateRendererInterface::class, function (Container $c) {
            return $c->get(TwigTemplateAdapter::class);
        });

        $this->container?->singleton(ViewResolver::class, function (Container $c) {
            $registry = $c->hasBindingOrInstance(ViewRegistry::class)
                ? $c->get(ViewRegistry::class)
                : ViewRegistry::getDefaultInstance();
            return new ViewResolver($registry instanceof ViewRegistry ? $registry : null);
        });

        if ($this->container?->hasBindingOrInstance(ThemeManager::class) !== true) {
            $this->container?->singleton(ThemeManager::class, function () {
                return new ThemeManager();
            });
        }

        if ($this->container?->hasBindingOrInstance(TemplateEngine::class) !== true) {
            $this->container?->singleton(TemplateEngine::class, function (Container $c) {
                $themeDefaults = $c->has(ThemeDefaultsService::class)
                    ? $c->get(ThemeDefaultsService::class)
                    : null;
                return new TemplateEngine(
                    themeManager: $c->get(ThemeManager::class),
                    viewResolver: $c->get(ViewResolver::class),
                    twig: $c->get(TwigTemplateAdapter::class),
                    themeDefaultsService: $themeDefaults instanceof ThemeDefaultsService ? $themeDefaults : null
                );
            });
        }

        $this->container?->singleton(ThemeResolutionService::class, function () {
            return new ThemeResolutionService();
        });

        $this->container?->singleton(\App\View\PageBuilder\PageBuilderEngine::class, function (Container $c) {
            return new \App\View\PageBuilder\PageBuilderEngine($c->get(ComponentRegistry::class));
        });

        $this->container?->singleton(\App\View\PageBuilder\LayoutManager::class, function () {
            return new \App\View\PageBuilder\LayoutManager();
        });

        $this->container?->singleton(\App\View\PageBuilder\PageBuilderRenderer::class, function (Container $c) {
            return new \App\View\PageBuilder\PageBuilderRenderer(
                builderEngine: $c->get(\App\View\PageBuilder\PageBuilderEngine::class),
                layoutManager: $c->get(\App\View\PageBuilder\LayoutManager::class),
                templateEngine: $c->get(TemplateEngine::class)
            );
        });

        $this->container?->singleton(\App\View\Shell\ForumShell::class, function () {
            return new \App\View\Shell\ForumShell();
        });

        $this->container?->singleton(\App\Application\Services\ForumNavigationProvider::class, function () {
            return new \App\Application\Services\ForumNavigationProvider();
        });

        if ($this->container?->hasBindingOrInstance(Translator::class) !== true) {
            $this->container?->singleton(Translator::class, function () {
                return new Translator();
            });
        }

        if ($this->container?->hasBindingOrInstance(SettingsSchemaManager::class) !== true) {
            $this->container?->singleton(SettingsSchemaManager::class, function () {
                return new SettingsSchemaManager();
            });
        }

        $this->container->singleton(ThemeMarketplaceProviderInterface::class, function () {
            return new ThemeMarketplaceClient(null, $this->container->get(HttpClientInterface::class));
        });

        $this->container->singleton(DateTimeFormatterInterface::class, function () {
            $repo = $this->container->has(LocalizationPolicyRepositoryInterface::class)
                ? $this->container->get(LocalizationPolicyRepositoryInterface::class)
                : null;
            return new IntlDateTimeFormatterAdapter($repo);
        });
    }

    public function boot(?RuntimeContext $context = null): void
    {
    }
}
