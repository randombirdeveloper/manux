<?php

declare(strict_types=1);

namespace App\Plugins\DiscordTelegramNotifierPlugin;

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

final class DiscordTelegramNotifierPluginServiceProvider implements FeatureProviderInterface, MenuContributorInterface
{
    public function menuItems(): iterable
    {
        return [
            new AdminNavItem(
                key: 'bot_notifications',
                routeName: 'admin.bot_notifications',
                labelKey: 'plugins.bot_notifier.title',
                iconClass: 'fa-robot',
                group: AdminNavGroup::COMMUNICATION,
                order: 50,
                permission: SystemCapability::SETTINGS_VIEW->value,
                extensionNamespace: 'bot_notifier',
                parentKey: 'notifications_group',
            ),
        ];
    }
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('bot_notifier', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Application\Contracts\ChatbotNotifierInterface::class, \App\Infrastructure\Services\DefaultChatbotNotifier::class);
        $context->singleton(\App\Http\Controllers\Admin\AdminBotNotificationController::class, function () use ($context) {
            $notifier = $context->get(\App\Application\Contracts\ChatbotNotifierInterface::class);
            $translator = $context->get(\App\I18n\Translator::class);
            $responder = $context->get(\App\Http\Responders\AdminResponder::class);

            return new \App\Http\Controllers\Admin\AdminBotNotificationController($notifier, $responder, $translator);
        });
    }

    public function boot(RuntimeContext $context): void
    {
        DiscordTelegramNotifierPlugin::setAttached(true);
        foreach ($this->menuItems() as $item) {
            AdminNavigationRegistry::getDefaultInstance()->register($item);
        }
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('DiscordTelegramNotifierPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'bot_notifier'));

        $apiFile = \App\Core\Path::plugin('DiscordTelegramNotifierPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'bot_notifier'));

        return $definitions;
    }

    public function translations(): array
    {
        return \App\Core\I18n\TranslationSourceRegistry::discoverDirectorySources(
            'bot_notifier',
            \App\Core\Path::plugin('DiscordTelegramNotifierPlugin', 'Resources/lang')
        );
    }

    public function middlewares(): array
    {
        return [];
    }

    public function views(): array
    {
        $viewDir = \App\Core\Path::plugin('DiscordTelegramNotifierPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('bot_notifier', 'plugin.bot_notifier', $viewDir, [
  0 => 'admin/bot-notifications/index',
])];
        }

        return [];
    }
}
