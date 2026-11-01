<?php

declare(strict_types=1);

namespace App\Plugins\ReputationStorePlugin;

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

final class ReputationStorePluginServiceProvider implements FeatureProviderInterface, MenuContributorInterface
{
    public function menuItems(): iterable
    {
        return [
            new AdminNavItem(
                key: 'reputation_store',
                routeName: 'admin.reputation_store',
                labelKey: 'plugins.reputation_store.admin_title',
                iconClass: 'fa-store',
                group: AdminNavGroup::SYSTEM,
                order: 27,
                permission: SystemCapability::SETTINGS_VIEW->value,
                extensionNamespace: 'reputation_store',
                parentKey: 'system_tools_group',
            ),
        ];
    }
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('reputation_store', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Plugins\ReputationStorePlugin\Repositories\ReputationStoreRepositoryInterface::class, function () use ($context) {
            return new \App\Plugins\ReputationStorePlugin\Repositories\DatabaseReputationStoreRepository($context->get(\App\Database\Connection::class));
        });
        $context->singleton(\App\Plugins\ReputationStorePlugin\Services\ReputationStoreService::class, function () use ($context) {
            return new \App\Plugins\ReputationStorePlugin\Services\ReputationStoreService(
                $context->get(\App\Plugins\ReputationStorePlugin\Repositories\ReputationStoreRepositoryInterface::class),
                $context->has(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class) ? $context->get(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class) : null,
                $context->has(\App\Modules\Engagement\Domain\Repository\BadgeRepositoryInterface::class) ? $context->get(\App\Modules\Engagement\Domain\Repository\BadgeRepositoryInterface::class) : null,
                $context->has(\App\Modules\Engagement\Domain\Repository\UserBadgeRepositoryInterface::class) ? $context->get(\App\Modules\Engagement\Domain\Repository\UserBadgeRepositoryInterface::class) : null
            );
        });
        $context->singleton(\App\Plugins\ReputationStorePlugin\Controllers\ReputationStoreController::class, function () use ($context) {
            return new \App\Plugins\ReputationStorePlugin\Controllers\ReputationStoreController($context->get(\App\Plugins\ReputationStorePlugin\Services\ReputationStoreService::class));
        });
        $context->singleton(\App\Plugins\ReputationStorePlugin\Controllers\AdminReputationStoreController::class, fn () => new \App\Plugins\ReputationStorePlugin\Controllers\AdminReputationStoreController(
            $context->get(\App\Plugins\ReputationStorePlugin\Services\ReputationStoreService::class),
            $context->get(\App\Http\Responders\AdminResponder::class),
            $context->get(\App\I18n\Translator::class)
        ));
        \App\Events\Hook::addAction('thread.created', function (object $event) use ($context): void {
            $userId = (int)($event->user_id ?? 0);
            if ($userId > 0 && $context->has(\App\Plugins\ReputationStorePlugin\Services\ReputationStoreService::class)) {
                $context->get(\App\Plugins\ReputationStorePlugin\Services\ReputationStoreService::class)->record($userId, 'thread_created');
            }
        });
        \App\Events\Hook::addAction('post.created', function (object $post) use ($context): void {
            $userId = (int)($post->user_id ?? 0);
            if ($userId > 0 && $context->has(\App\Plugins\ReputationStorePlugin\Services\ReputationStoreService::class)) {
                $context->get(\App\Plugins\ReputationStorePlugin\Services\ReputationStoreService::class)->record($userId, 'post_created');
            }
        });
        \App\Events\Hook::addAction('vote.cast', function (object $vote) use ($context): void {
            $userId = (int)($vote->user_id ?? 0);
            if ($userId > 0 && $context->has(\App\Plugins\ReputationStorePlugin\Services\ReputationStoreService::class)) {
                $context->get(\App\Plugins\ReputationStorePlugin\Services\ReputationStoreService::class)->record($userId, 'vote_cast');
            }
        });
    }

    public function boot(RuntimeContext $context): void
    {
        ReputationStorePlugin::setAttached(true);
        foreach ($this->menuItems() as $item) {
            AdminNavigationRegistry::getDefaultInstance()->register($item);
        }
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('ReputationStorePlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'reputation_store'));

        $apiFile = \App\Core\Path::plugin('ReputationStorePlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'reputation_store'));

        return $definitions;
    }

    public function translations(): array
    {
        return \App\Core\I18n\TranslationSourceRegistry::discoverDirectorySources(
            'reputation_store',
            \App\Core\Path::plugin('ReputationStorePlugin', 'Resources/lang')
        );
    }

    public function middlewares(): array
    {
        return [];
    }

    public function views(): array
    {
        $viewDir = \App\Core\Path::plugin('ReputationStorePlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('reputation_store', 'plugin.reputation_store', $viewDir, [
  0 => 'admin/reputation-store/index',
])];
        }

        return [];
    }
}
