<?php

declare(strict_types=1);

namespace App\Plugins\MailTesterPlugin;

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

final class MailTesterPluginServiceProvider implements FeatureProviderInterface, MenuContributorInterface
{
    public function menuItems(): iterable
    {
        return [
            new AdminNavItem(
                key: 'mail_test',
                routeName: 'admin.mail_test',
                labelKey: 'admin.modules.mail_test.title',
                iconClass: 'fa-paper-plane',
                group: AdminNavGroup::COMMUNICATION,
                order: 40,
                permission: SystemCapability::SETTINGS_VIEW->value,
                extensionNamespace: 'mail_tester',
                parentKey: 'notifications_group',
            ),
        ];
    }
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('mail_tester', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
    }

    public function boot(RuntimeContext $context): void
    {
        MailTesterPlugin::setAttached(true);
        foreach ($this->menuItems() as $item) {
            AdminNavigationRegistry::getDefaultInstance()->register($item);
        }
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('MailTesterPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'mail_tester'));

        $apiFile = \App\Core\Path::plugin('MailTesterPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'mail_tester'));

        return $definitions;
    }

    public function translations(): array
    {
        return \App\Core\I18n\TranslationSourceRegistry::discoverDirectorySources(
            'mail_tester',
            \App\Core\Path::plugin('MailTesterPlugin', 'Resources/lang')
        );
    }

    public function middlewares(): array
    {
        return [];
    }

    public function views(): array
    {
        $viewDir = \App\Core\Path::plugin('MailTesterPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('mail_tester', 'plugin.mail-tester', $viewDir, [
  0 => 'admin/mail-test/index',
])];
        }

        return [];
    }
}
