<?php

declare(strict_types=1);

namespace App\Plugins\SpaNavigationPlugin;

use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;
use App\Domain\Enums\AdminNavGroup;
use App\Navigation\AdminNavItem;
use App\Navigation\AdminNavigationRegistry;
use App\Domain\Enums\SystemCapability;
use Framework\Contracts\Extension\MenuContributorInterface;

final class SpaNavigationPluginServiceProvider implements FeatureProviderInterface, MenuContributorInterface
{
    public function menuItems(): iterable
    {
        return [
            new AdminNavItem(
                key: 'spa',
                routeName: 'admin.spa',
                labelKey: 'plugins.spa.title',
                iconClass: 'fa-bolt',
                group: AdminNavGroup::APPEARANCE,
                order: 70,
                permission: SystemCapability::SETTINGS_VIEW->value,
                extensionNamespace: 'spa_navigation',
                parentKey: 'appearance_group',
            ),
        ];
    }
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('spa_navigation', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Plugins\SpaNavigationPlugin\Controllers\AdminSpaNavigationController::class, function () {
            return new \App\Plugins\SpaNavigationPlugin\Controllers\AdminSpaNavigationController();
        });
    }

    public function boot(RuntimeContext $context): void
    {
        SpaNavigationPlugin::setAttached(true);
        foreach ($this->menuItems() as $item) {
            AdminNavigationRegistry::getDefaultInstance()->register($item);
        }

        \App\View\Theme\ThemeHookEngine::getInstance()->addHook('spa_scripts', function () use ($context): string {
            if (!SpaNavigationPlugin::isAttached()) {
                return '';
            }
            if ($context->has(\Framework\Contracts\Extension\ExtensionFeatureAvailabilityInterface::class) && !extension_active('spa_navigation')) {
                return '';
            }

            $settings = new \App\Settings\SettingsSchemaManager();
            if (!(bool)$settings->getSetting('spa_navigation_enabled', true)) {
                return '';
            }

            $engine = (string)$settings->getSetting('spa_navigation_engine', 'turbo');
            return trim(\App\Core\FileLoader::capture('plugin.spa_navigation.partials/scripts', [
                'source' => asset('js/spa-navigation.js'),
                'integrity' => asset_integrity('js/spa-navigation.js'),
                'engine' => $engine,
            ]));
        });
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('SpaNavigationPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'spa_navigation'));

        $apiFile = \App\Core\Path::plugin('SpaNavigationPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'spa_navigation'));

        return $definitions;
    }

    public function translations(): array
    {
        return \App\Core\I18n\TranslationSourceRegistry::discoverDirectorySources(
            'spa_navigation',
            \App\Core\Path::plugin('SpaNavigationPlugin', 'Resources/lang')
        );
    }

    public function middlewares(): array
    {
        return [];
    }

    public function views(): array
    {
        $viewDir = \App\Core\Path::plugin('SpaNavigationPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('spa_navigation', 'plugin.spa_navigation', $viewDir, [
  0 => 'admin/spa/index',
  1 => 'partials/scripts',
])];
        }

        return [];
    }
}
