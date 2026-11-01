<?php

declare(strict_types=1);

namespace App\Plugins\NewsletterPlugin;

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

final class NewsletterPluginServiceProvider implements FeatureProviderInterface, MenuContributorInterface
{
    public function menuItems(): iterable
    {
        return [
            new AdminNavItem(
                key: 'newsletter',
                routeName: 'admin.newsletter',
                labelKey: 'plugins.newsletter.title',
                iconClass: 'fa-envelopes-bulk',
                group: AdminNavGroup::COMMUNICATION,
                order: 60,
                permission: SystemCapability::SETTINGS_VIEW->value,
                extensionNamespace: 'newsletter',
                parentKey: 'notifications_group',
            ),
        ];
    }
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('newsletter', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Plugins\NewsletterPlugin\Services\NewsletterDispatcher::class, function () {
            return new \App\Plugins\NewsletterPlugin\Services\NewsletterDispatcher();
        });
        $context->singleton(\App\Plugins\NewsletterPlugin\Controllers\AdminNewsletterController::class, function () {
            return new \App\Plugins\NewsletterPlugin\Controllers\AdminNewsletterController();
        });
        $context->singleton(\App\Plugins\NewsletterPlugin\Controllers\NewsletterWebController::class, function () {
            return new \App\Plugins\NewsletterPlugin\Controllers\NewsletterWebController();
        });
    }

    public function boot(RuntimeContext $context): void
    {
        NewsletterPlugin::setAttached(true);
        foreach ($this->menuItems() as $item) {
            AdminNavigationRegistry::getDefaultInstance()->register($item);
        }
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('NewsletterPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'newsletter'));

        $apiFile = \App\Core\Path::plugin('NewsletterPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'newsletter'));

        return $definitions;
    }

    public function translations(): array
    {
        return \App\Core\I18n\TranslationSourceRegistry::discoverDirectorySources(
            'newsletter',
            \App\Core\Path::plugin('NewsletterPlugin', 'Resources/lang')
        );
    }

    public function middlewares(): array
    {
        return [];
    }

    public function views(): array
    {
        $viewDir = \App\Core\Path::plugin('NewsletterPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('newsletter', 'plugin.newsletter', $viewDir, [
  0 => 'admin/newsletter/index',
])];
        }

        return [];
    }
}
