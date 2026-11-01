<?php

declare(strict_types=1);

namespace App\Plugins\AnnouncementPlugin;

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

final class AnnouncementPluginServiceProvider implements FeatureProviderInterface, MenuContributorInterface
{
    public function menuItems(): iterable
    {
        return [
            new AdminNavItem(
                key: 'announcements',
                routeName: 'admin.announcements',
                labelKey: 'admin.modules.announcements.title',
                iconClass: 'fa-bullhorn',
                group: AdminNavGroup::CONTENT,
                order: 20,
                permission: SystemCapability::SETTINGS_VIEW->value,
                extensionNamespace: 'announcement',
                parentKey: 'content_tools',
            ),
        ];
    }
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('announcement', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
    }

    public function boot(RuntimeContext $context): void
    {
        AnnouncementPlugin::setAttached(true);
        foreach ($this->menuItems() as $item) {
            AdminNavigationRegistry::getDefaultInstance()->register($item);
        }

        \App\View\Theme\ThemeHookEngine::getInstance()->addHook('site_announcement_banner', function (mixed $message = null, string $type = 'info'): string {
            if (!AnnouncementPlugin::isAttached() || empty($message)) {
                return '';
            }

            return trim(\App\Core\FileLoader::capture('plugin.announcement.components/banner', [
                'message' => (string)$message,
                'type' => $type,
            ]));
        });
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('AnnouncementPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'announcement'));

        $apiFile = \App\Core\Path::plugin('AnnouncementPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'announcement'));

        return $definitions;
    }

    public function translations(): array
    {
        return \App\Core\I18n\TranslationSourceRegistry::discoverDirectorySources(
            'announcement',
            \App\Core\Path::plugin('AnnouncementPlugin', 'Resources/lang')
        );
    }

    public function middlewares(): array
    {
        return [];
    }

    public function views(): array
    {
        $viewDir = \App\Core\Path::plugin('AnnouncementPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('announcement', 'plugin.announcement', $viewDir, [
  0 => 'admin/announcements/index',
  1 => 'components/banner',
])];
        }

        return [];
    }
}
