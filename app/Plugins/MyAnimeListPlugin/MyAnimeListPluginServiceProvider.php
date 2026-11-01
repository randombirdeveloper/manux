<?php

declare(strict_types=1);

namespace App\Plugins\MyAnimeListPlugin;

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

final class MyAnimeListPluginServiceProvider implements FeatureProviderInterface, MenuContributorInterface
{
    public function menuItems(): iterable
    {
        return [
            new AdminNavItem(
                key: 'mal',
                routeName: 'admin.mal',
                labelKey: 'plugins.mal.title',
                iconClass: 'fa-dragon',
                group: AdminNavGroup::CONTENT,
                order: 80,
                permission: SystemCapability::SETTINGS_VIEW->value,
                extensionNamespace: 'my_anime_list',
                parentKey: 'content_tools',
            ),
        ];
    }
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('my_anime_list', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Modules\Experience\Domain\Repository\MalProfileRepositoryInterface::class, function (\App\Core\Container $c): \App\Modules\Experience\Domain\Repository\MalProfileRepositoryInterface {
            $em = $c->has(\App\Database\EntityManager::class) ? $c->get(\App\Database\EntityManager::class) : new \App\Database\EntityManager();
            return new \App\Modules\Experience\Infrastructure\Persistence\DatabaseMalProfileRepository($em);
        });

        $context->singleton(\App\Plugins\MyAnimeListPlugin\Services\MalApiClient::class, function (\App\Core\Container $c): \App\Plugins\MyAnimeListPlugin\Services\MalApiClient {
            $profiles = $c->has(\App\Modules\Experience\Domain\Repository\MalProfileRepositoryInterface::class) ? $c->get(\App\Modules\Experience\Domain\Repository\MalProfileRepositoryInterface::class) : null;
            $http = $c->has(\App\Application\Contracts\HttpClientInterface::class) ? $c->get(\App\Application\Contracts\HttpClientInterface::class) : null;
            $settings = $c->has(\App\Settings\SettingsSchemaManager::class) ? $c->get(\App\Settings\SettingsSchemaManager::class) : null;
            $logger = $c->has(\Psr\Log\LoggerInterface::class) ? $c->get(\Psr\Log\LoggerInterface::class) : null;
            return new \App\Plugins\MyAnimeListPlugin\Services\MalApiClient($profiles, $http, $settings, $logger);
        });
        $context->singleton(\App\Plugins\MyAnimeListPlugin\Controllers\AdminMalController::class, function () {
            return new \App\Plugins\MyAnimeListPlugin\Controllers\AdminMalController();
        });

        $context->singleton(\App\Plugins\MyAnimeListPlugin\Controllers\MalApiController::class, function () {
            return new \App\Plugins\MyAnimeListPlugin\Controllers\MalApiController();
        });
    }

    public function boot(RuntimeContext $context): void
    {
        MyAnimeListPlugin::setAttached(true);
        foreach ($this->menuItems() as $item) {
            AdminNavigationRegistry::getDefaultInstance()->register($item);
        }

        \App\View\SlotRegistry::register('profile.sidebar', \App\Plugins\MyAnimeListPlugin\Components\MyAnimeListProfileSidebarComponent::class);
        \App\View\SlotRegistry::register('profile.tabs', \App\Plugins\MyAnimeListPlugin\Components\MyAnimeListProfileTabComponent::class);
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('MyAnimeListPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'my_anime_list'));

        $apiFile = \App\Core\Path::plugin('MyAnimeListPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'my_anime_list'));

        return $definitions;
    }

    public function translations(): array
    {
        return \App\Core\I18n\TranslationSourceRegistry::discoverDirectorySources(
            'my_anime_list',
            \App\Core\Path::plugin('MyAnimeListPlugin', 'Resources/lang')
        );
    }

    public function middlewares(): array
    {
        return [];
    }

    public function views(): array
    {
        $viewDir = \App\Core\Path::plugin('MyAnimeListPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('my_anime_list', 'plugin.my_anime_list', $viewDir, [
  0 => 'admin/mal/index',
])];
        }

        return [];
    }
}
