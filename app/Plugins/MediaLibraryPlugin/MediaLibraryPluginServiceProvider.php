<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin;

use Framework\Contracts\Extension\MigrationContributorInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Auth\Gate;
use App\Core\Container;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteFileLoader;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;
use App\Database\Connection;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Application\Services\CollectionService;
use App\Plugins\MediaLibraryPlugin\Application\Services\LibraryService;
use App\Plugins\MediaLibraryPlugin\Application\Services\MediaCatalogSyncService;
use App\Plugins\MediaLibraryPlugin\Application\Services\MediaListLikeService;
use App\Plugins\MediaLibraryPlugin\Application\Services\MediaListProjectionRebuilder;
use App\Plugins\MediaLibraryPlugin\Application\Services\MediaPolicyService;
use App\Plugins\MediaLibraryPlugin\Application\Services\TierListService;
use App\Plugins\MediaLibraryPlugin\Application\Services\TierTemplateService;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaCustomList;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaEntry;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaTierList;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaTierTemplate;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaCustomListRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaEntryRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaItemRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaListDiscoveryRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaListLikeRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaListProjectionRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaProviderCacheRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaTierListRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaTierTemplateRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence\PdoMediaListLikeRepository;
use App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence\PdoMediaListProjectionRepository;
use App\Plugins\MediaLibraryPlugin\HTTP\Controllers\Admin\AdminMediaController;
use App\Plugins\MediaLibraryPlugin\HTTP\Controllers\Api\CollectionApiController;
use App\Plugins\MediaLibraryPlugin\HTTP\Controllers\Api\LibraryApiController;
use App\Plugins\MediaLibraryPlugin\HTTP\Controllers\Api\MediaCatalogApiController;
use App\Plugins\MediaLibraryPlugin\HTTP\Controllers\Api\MediaListApiController;
use App\Plugins\MediaLibraryPlugin\HTTP\Controllers\Api\TierListApiController;
use App\Plugins\MediaLibraryPlugin\HTTP\Controllers\Api\TierTemplateApiController;
use App\Plugins\MediaLibraryPlugin\HTTP\Controllers\Web\MediaLibraryWebController;
use App\Plugins\MediaLibraryPlugin\HTTP\Controllers\Web\MediaListWebController;
use App\Plugins\MediaLibraryPlugin\HTTP\Controllers\Web\TierListWebController;
use App\Plugins\MediaLibraryPlugin\Infrastructure\Http\ProviderHttpClient;
use App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence\PdoMediaCustomListRepository;
use App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence\PdoMediaEntryRepository;
use App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence\PdoMediaItemRepository;
use App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence\PdoMediaListDiscoveryRepository;
use App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence\PdoMediaProviderCacheRepository;
use App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence\PdoMediaTierListRepository;
use App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence\PdoMediaTierTemplateRepository;
use App\Plugins\MediaLibraryPlugin\Infrastructure\Providers\JikanProviderAdapter;
use App\Plugins\MediaLibraryPlugin\Infrastructure\Providers\KitsuProviderAdapter;
use App\Plugins\MediaLibraryPlugin\Infrastructure\Providers\MalProviderAdapter;
use App\Plugins\MediaLibraryPlugin\Infrastructure\Providers\MangaDexProviderAdapter;
use App\Plugins\MediaLibraryPlugin\Infrastructure\Providers\MangaUpdatesProviderAdapter;
use App\Settings\SettingsSchemaManager;
use App\View\TemplateEngine;
use Framework\Contracts\Extension\MenuContributorInterface;
use Framework\Contracts\Extension\PermissionContributorInterface;

final class MediaLibraryPluginServiceProvider implements FeatureProviderInterface, MigrationContributorInterface, PermissionContributorInterface, MenuContributorInterface
{
    public function menuItems(): iterable
    {
        return [
            new \App\Navigation\AdminNavItem('media', 'admin.media', 'admin.modules.media.title', 'fa-images', \App\Domain\Enums\AdminNavGroup::CONTENT, 30, \App\Domain\Enums\SystemCapability::SETTINGS_VIEW->value, 'media_library', 'content_tools'),
            new \App\Navigation\AdminNavItem('media_presets', 'admin.media.presets', 'admin.modules.media.presets_title', 'fa-wand-magic-sparkles', \App\Domain\Enums\AdminNavGroup::CONTENT, 35, \App\Domain\Enums\SystemCapability::SETTINGS_VIEW->value, 'media_library', 'content_tools'),
        ];
    }

    public function permissions(): iterable
    {
        return MediaLibraryPermission::cases();
    }

    public function migrations(): array
    {
        return [
            \App\Plugins\MediaLibraryPlugin\Migrations\CreateMediaLibraryTablesMigration::class,
            \App\Plugins\MediaLibraryPlugin\Migrations\SeedMediaLibraryPermissionsMigration::class,
            \App\Plugins\MediaLibraryPlugin\Migrations\UpgradeMediaListDiscoveryAndLikesTablesMigration::class,
        ];
    }
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('media_library', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $container = $context;
        $container->singleton(MediaItemRepositoryInterface::class, fn (Container $c) => new PdoMediaItemRepository($c->has(Connection::class) ? $c->get(Connection::class) : null));
        $container->singleton(MediaEntryRepositoryInterface::class, fn (Container $c) => new PdoMediaEntryRepository($c->has(Connection::class) ? $c->get(Connection::class) : null));
        $container->singleton(MediaCustomListRepositoryInterface::class, fn (Container $c) => new PdoMediaCustomListRepository($c->has(Connection::class) ? $c->get(Connection::class) : null));
        $container->singleton(MediaTierTemplateRepositoryInterface::class, fn (Container $c) => new PdoMediaTierTemplateRepository($c->has(Connection::class) ? $c->get(Connection::class) : null));
        $container->singleton(MediaTierListRepositoryInterface::class, fn (Container $c) => new PdoMediaTierListRepository($c->has(Connection::class) ? $c->get(Connection::class) : null));
        $container->singleton(MediaProviderCacheRepositoryInterface::class, fn (Container $c) => new PdoMediaProviderCacheRepository($c->has(Connection::class) ? $c->get(Connection::class) : null));
        $container->singleton(ProviderHttpClient::class, fn (Container $c) => new ProviderHttpClient($c->get(MediaProviderCacheRepositoryInterface::class)));
        $container->singleton(JikanProviderAdapter::class, fn (Container $c) => new JikanProviderAdapter($c->get(ProviderHttpClient::class)));
        $container->singleton(MalProviderAdapter::class, fn (Container $c) => new MalProviderAdapter($c->get(ProviderHttpClient::class)));
        $container->singleton(KitsuProviderAdapter::class, fn (Container $c) => new KitsuProviderAdapter($c->get(ProviderHttpClient::class)));
        $container->singleton(MangaDexProviderAdapter::class, fn (Container $c) => new MangaDexProviderAdapter($c->get(ProviderHttpClient::class)));
        $container->singleton(MangaUpdatesProviderAdapter::class, fn (Container $c) => new MangaUpdatesProviderAdapter($c->get(ProviderHttpClient::class)));
        $container->singleton(\App\Plugins\Ports\MediaCatalogPort::class, fn (Container $c) => new \App\Plugins\MediaLibraryPlugin\Application\Services\MediaCatalogPortService($c->get(MediaItemRepositoryInterface::class)));
        $container->singleton(\App\Plugins\Ports\UserProgressPort::class, fn (Container $c) => new \App\Plugins\MediaLibraryPlugin\Application\Services\UserProgressPortService($c->get(MediaEntryRepositoryInterface::class)));

        $container->singleton(MediaCatalogSyncService::class, function (Container $c): MediaCatalogSyncService {
            $service = new MediaCatalogSyncService($c->get(MediaItemRepositoryInterface::class));
            $service->registerProvider($c->get(JikanProviderAdapter::class));
            $service->registerProvider($c->get(MalProviderAdapter::class));
            $service->registerProvider($c->get(KitsuProviderAdapter::class));
            $service->registerProvider($c->get(MangaDexProviderAdapter::class));
            $service->registerProvider($c->get(MangaUpdatesProviderAdapter::class));
            return $service;
        });

        $container->singleton(MediaPolicyService::class, fn () => new MediaPolicyService());
        $container->singleton(LibraryService::class, fn (Container $c) => new LibraryService(
            $c->get(MediaEntryRepositoryInterface::class),
            $c->get(MediaItemRepositoryInterface::class)
        ));
        $container->singleton(MediaListProjectionRepositoryInterface::class, fn (Container $c) => new PdoMediaListProjectionRepository(
            $c->has(Connection::class) ? $c->get(Connection::class) : null
        ));
        $container->singleton(MediaListLikeRepositoryInterface::class, fn (Container $c) => new PdoMediaListLikeRepository(
            $c->has(Connection::class) ? $c->get(Connection::class) : null
        ));
        $container->singleton(MediaListProjectionRebuilder::class, fn (Container $c) => new MediaListProjectionRebuilder(
            $c->get(MediaListProjectionRepositoryInterface::class)
        ));
        $container->singleton(MediaListDiscoveryRepositoryInterface::class, fn (Container $c) => new PdoMediaListDiscoveryRepository(
            $c->has(Connection::class) ? $c->get(Connection::class) : null,
            null,
            $c->get(MediaPolicyService::class)
        ));
        $container->singleton(MediaListLikeService::class, fn (Container $c) => new MediaListLikeService(
            $c->get(MediaListLikeRepositoryInterface::class),
            null,
            $c->get(MediaCustomListRepositoryInterface::class),
            $c->get(MediaTierListRepositoryInterface::class),
            $c->get(MediaPolicyService::class)
        ));
        $container->singleton(CollectionService::class, fn (Container $c) => new CollectionService(
            $c->get(MediaCustomListRepositoryInterface::class),
            $c->get(MediaItemRepositoryInterface::class),
            $c->get(MediaListProjectionRebuilder::class)
        ));
        $container->singleton(TierListService::class, fn (Container $c) => new TierListService(
            $c->get(MediaTierListRepositoryInterface::class),
            $c->get(MediaTierTemplateRepositoryInterface::class),
            $c->get(MediaListProjectionRebuilder::class)
        ));
        $container->singleton(TierTemplateService::class, fn (Container $c) => new TierTemplateService(
            $c->get(MediaTierTemplateRepositoryInterface::class)
        ));
        $container->singleton(MediaCatalogApiController::class, fn (Container $c) => new MediaCatalogApiController(
            $c->get(MediaCatalogSyncService::class),
            $c->get(MediaItemRepositoryInterface::class)
        ));
        $container->singleton(LibraryApiController::class, fn (Container $c) => new LibraryApiController(
            $c->get(LibraryService::class),
            $c->get(MediaEntryRepositoryInterface::class),
            $c->get(MediaPolicyService::class)
        ));
        $container->singleton(CollectionApiController::class, fn (Container $c) => new CollectionApiController(
            $c->get(CollectionService::class),
            $c->get(MediaCustomListRepositoryInterface::class),
            $c->get(MediaPolicyService::class),
            null,
            $c->get(MediaListDiscoveryRepositoryInterface::class)
        ));
        $container->singleton(TierListApiController::class, fn (Container $c) => new TierListApiController(
            $c->get(TierListService::class),
            $c->get(MediaTierListRepositoryInterface::class),
            $c->get(MediaPolicyService::class),
            $c->get(MediaListDiscoveryRepositoryInterface::class)
        ));
        $container->singleton(TierTemplateApiController::class, fn (Container $c) => new TierTemplateApiController(
            $c->get(TierTemplateService::class),
            $c->get(MediaTierTemplateRepositoryInterface::class),
            $c->get(MediaPolicyService::class)
        ));
        $container->singleton(MediaLibraryWebController::class, fn (Container $c) => new MediaLibraryWebController(
            $c->get(TemplateEngine::class),
            $c->get(MediaItemRepositoryInterface::class),
            $c->get(LibraryService::class),
            $c->get(MediaCustomListRepositoryInterface::class),
            $c->get(MediaPolicyService::class),
            $c->has(UserRepositoryInterface::class) ? $c->get(UserRepositoryInterface::class) : null,
            $c->get(MediaListDiscoveryRepositoryInterface::class)
        ));
        $container->singleton(TierListWebController::class, fn (Container $c) => new TierListWebController(
            $c->get(TemplateEngine::class),
            $c->get(MediaTierListRepositoryInterface::class),
            $c->get(MediaTierTemplateRepositoryInterface::class),
            $c->get(MediaItemRepositoryInterface::class),
            $c->get(MediaPolicyService::class),
            $c->has(UserRepositoryInterface::class) ? $c->get(UserRepositoryInterface::class) : null,
            $c->get(MediaListDiscoveryRepositoryInterface::class)
        ));
        $container->singleton(AdminMediaController::class, fn (Container $c) => new AdminMediaController(
            $c->get(MediaCatalogSyncService::class),
            $c->get(MediaTierTemplateRepositoryInterface::class),
            $c->get(TierTemplateService::class),
            $c->has(SettingsSchemaManager::class) ? $c->get(SettingsSchemaManager::class) : new SettingsSchemaManager(),
            $c->get(AdminResponder::class),
            $c->get(Translator::class)
        ));
        $container->singleton(MediaListWebController::class, fn (Container $c) => new MediaListWebController(
            $c->get(TemplateEngine::class),
            $c->get(MediaListDiscoveryRepositoryInterface::class),
            $c->get(MediaPolicyService::class)
        ));
        $container->singleton(MediaListApiController::class, fn (Container $c) => new MediaListApiController(
            $c->get(MediaListDiscoveryRepositoryInterface::class),
            $c->get(MediaListLikeService::class)
        ));

        Gate::definePolicy(MediaEntry::class, \App\Plugins\MediaLibraryPlugin\Policies\MediaEntryPolicy::class);
        Gate::definePolicy(MediaCustomList::class, \App\Plugins\MediaLibraryPlugin\Policies\MediaCustomListPolicy::class);
        Gate::definePolicy(MediaTierList::class, \App\Plugins\MediaLibraryPlugin\Policies\MediaTierListPolicy::class);
        Gate::definePolicy(MediaTierTemplate::class, \App\Plugins\MediaLibraryPlugin\Policies\MediaTierTemplatePolicy::class);
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('MediaLibraryPlugin', 'Infrastructure/Http/Routes/web.php');
        if (file_exists($webFile)) {
            $definitions = array_merge($definitions, RouteFileLoader::load($webFile, RouteScope::WEB, 'media_library'));
        }

        $apiFile = \App\Core\Path::plugin('MediaLibraryPlugin', 'Infrastructure/Http/Routes/api.php');
        if (file_exists($apiFile)) {
            $definitions = array_merge($definitions, RouteFileLoader::load($apiFile, RouteScope::API, 'media_library'));
        }

        return $definitions;
    }

    public function translations(): array
    {
        return \App\Core\I18n\TranslationSourceRegistry::discoverDirectorySources(
            'media_library',
            \App\Core\Path::plugin('MediaLibraryPlugin', 'Resources/lang')
        );
    }

    public function middlewares(): array
    {
        return [];
    }

    public function views(): array
    {
        $viewDir = \App\Core\Path::plugin('MediaLibraryPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('media_library', 'plugin.media', $viewDir, ['catalog', 'library', 'collections', 'tierlists', 'templates', 'search', 'admin', 'lists'])];
        }
        return [];
    }

    public function boot(RuntimeContext $context): void
    {
        foreach ($this->menuItems() as $item) {
            \App\Navigation\AdminNavigationRegistry::getDefaultInstance()->register($item);
        }
        (new MediaLibraryPlugin())->boot(\App\Core\Container::getInstance());
    }
}
