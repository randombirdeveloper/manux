<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin;

use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Domain\Enums\AdminNavGroup;
use App\Navigation\AdminNavItem;
use App\Navigation\AdminNavigationRegistry;
use App\Plugins\ForumOverviewPlugin\Migrations\CreateForumOverviewSettingsTable;
use App\Domain\Enums\SystemCapability;
use Framework\Contracts\Extension\MenuContributorInterface;
use Framework\Contracts\Extension\MigrationContributorInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;

final class ForumOverviewPluginServiceProvider implements FeatureProviderInterface, MigrationContributorInterface, MenuContributorInterface
{
    public function menuItems(): iterable
    {
        return [
            new AdminNavItem(
                key: 'forum_overview',
                routeName: 'admin.plugins.forum_overview',
                labelKey: 'plugins.forum_overview.admin_title',
                iconClass: 'fa-table-columns',
                group: AdminNavGroup::CONTENT,
                order: 50,
                permission: SystemCapability::MANAGE_PLUGINS->value,
                extensionNamespace: 'forum_overview',
                parentKey: 'content_tools',
            ),
        ];
    }
    public function migrations(): array
    {
        return [
            CreateForumOverviewSettingsTable::class,
        ];
    }

    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('forum_overview', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        ForumOverviewRegistrar::registerServices($context);
    }

    public function boot(RuntimeContext $context): void
    {
        foreach ($this->menuItems() as $item) {
            AdminNavigationRegistry::getDefaultInstance()->register($item);
        }
        ForumOverviewRegistrar::bootServices($context);
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('ForumOverviewPlugin', 'Infrastructure/Http/Routes/web.php');
        if (file_exists($webFile)) {
            $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, \App\Core\Routing\RouteScope::WEB, 'forum_overview'));
        }

        return $definitions;
    }

    public function translations(): array
    {
        return \App\Core\I18n\TranslationSourceRegistry::discoverDirectorySources(
            'forum_overview',
            \App\Core\Path::plugin('ForumOverviewPlugin', 'Resources/lang')
        );
    }

    public function middlewares(): array
    {
        return [];
    }

    public function views(): array
    {
        $viewDir = \App\Core\Path::plugin('ForumOverviewPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [
                new \App\Core\View\ViewSource('forum_overview', 'plugin.forum_overview', $viewDir, [
                    'admin/plugins/forum_overview',
                    'forum-overview',
                    'forum_overview',
                ]),
            ];
        }

        return [];
    }
}
