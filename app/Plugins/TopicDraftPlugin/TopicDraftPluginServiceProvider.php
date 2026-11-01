<?php

declare(strict_types=1);

namespace App\Plugins\TopicDraftPlugin;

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

final class TopicDraftPluginServiceProvider implements FeatureProviderInterface, MenuContributorInterface
{
    public function menuItems(): iterable
    {
        return [
            new AdminNavItem(
                key: 'drafts',
                routeName: 'admin.drafts.settings',
                labelKey: 'plugins.draft.title',
                iconClass: 'fa-file-pen',
                group: AdminNavGroup::CONTENT,
                order: 90,
                permission: SystemCapability::SETTINGS_VIEW->value,
                extensionNamespace: 'topic_draft',
                parentKey: 'content_tools',
            ),
        ];
    }
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('topic_draft', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Plugins\TopicDraftPlugin\Controllers\AdminDraftSettingsController::class, function () {
            return new \App\Plugins\TopicDraftPlugin\Controllers\AdminDraftSettingsController();
        });
        $context->singleton(\App\Plugins\TopicDraftPlugin\Controllers\DraftApiController::class, function () {
            return new \App\Plugins\TopicDraftPlugin\Controllers\DraftApiController();
        });
    }

    public function boot(RuntimeContext $context): void
    {
        TopicDraftPlugin::setAttached(true);
        foreach ($this->menuItems() as $item) {
            AdminNavigationRegistry::getDefaultInstance()->register($item);
        }
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('TopicDraftPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'topic_draft'));

        $apiFile = \App\Core\Path::plugin('TopicDraftPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'topic_draft'));

        return $definitions;
    }

    public function translations(): array
    {
        return \App\Core\I18n\TranslationSourceRegistry::discoverDirectorySources(
            'topic_draft',
            \App\Core\Path::plugin('TopicDraftPlugin', 'Resources/lang')
        );
    }

    public function middlewares(): array
    {
        return [];
    }

    public function views(): array
    {
        $viewDir = \App\Core\Path::plugin('TopicDraftPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('topic_draft', 'plugin.topic_draft', $viewDir, [
  0 => 'admin/drafts/settings',
])];
        }

        return [];
    }
}
