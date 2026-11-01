<?php

declare(strict_types=1);

namespace App\Plugins\WebhookPlugin;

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

final class WebhookPluginServiceProvider implements FeatureProviderInterface, MenuContributorInterface
{
    public function menuItems(): iterable
    {
        return [
            new AdminNavItem(
                key: 'webhooks',
                routeName: 'admin.webhooks',
                labelKey: 'admin.modules.webhooks.title',
                iconClass: 'fa-satellite-dish',
                group: AdminNavGroup::COMMUNICATION,
                order: 5,
                permission: SystemCapability::SETTINGS_VIEW->value,
                extensionNamespace: 'webhook',
                parentKey: 'webhooks_group',
            ),
        ];
    }
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('webhook', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Http\Controllers\Admin\AdminWebhookController::class, function () use ($context) {
            $dispatcher = $context->get(\App\Webhooks\WebhookDispatcher::class);
            $translator = $context->get(\App\I18n\Translator::class);
            $responder = $context->get(\App\Http\Responders\AdminResponder::class);
            $webhooks = $context->has(\App\Modules\Operations\Domain\Repository\WebhookRepositoryInterface::class)
                ? $context->get(\App\Modules\Operations\Domain\Repository\WebhookRepositoryInterface::class)
                : null;

            return new \App\Http\Controllers\Admin\AdminWebhookController(
                new \App\Application\Admin\Webhooks\WebhookCommandService($webhooks, $dispatcher),
                new \App\Application\Admin\Webhooks\WebhookQueryService($webhooks),
                $responder,
                $translator
            );
        });

        $context->singleton(\App\Http\Controllers\Admin\AdminWebhookDeliveryController::class, function () use ($context) {
            $translator = $context->get(\App\I18n\Translator::class);
            $responder = $context->get(\App\Http\Responders\AdminResponder::class);
            $settings = $context->has(\App\Modules\Operations\Domain\Repository\SettingsRepositoryInterface::class)
                ? $context->get(\App\Modules\Operations\Domain\Repository\SettingsRepositoryInterface::class)
                : null;

            return new \App\Http\Controllers\Admin\AdminWebhookDeliveryController(
                new \App\Application\Admin\Webhooks\WebhookDeliveryQueryService($settings),
                $responder,
                $translator
            );
        });
    }

    public function boot(RuntimeContext $context): void
    {
        WebhookPlugin::setAttached(true);
        foreach ($this->menuItems() as $item) {
            AdminNavigationRegistry::getDefaultInstance()->register($item);
        }
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('WebhookPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'webhook'));

        $apiFile = \App\Core\Path::plugin('WebhookPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'webhook'));

        return $definitions;
    }

    public function translations(): array
    {
        return \App\Core\I18n\TranslationSourceRegistry::discoverDirectorySources(
            'webhook',
            \App\Core\Path::plugin('WebhookPlugin', 'Resources/lang')
        );
    }

    public function middlewares(): array
    {
        return [];
    }

    public function views(): array
    {
        $viewDir = \App\Core\Path::plugin('WebhookPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('webhook', 'plugin.webhook', $viewDir, [
  0 => 'admin/webhooks/index',
  1 => 'admin/webhooks/add',
  2 => 'admin/webhooks/edit',
  3 => 'admin/webhook-deliveries/index',
])];
        }

        return [];
    }
}
