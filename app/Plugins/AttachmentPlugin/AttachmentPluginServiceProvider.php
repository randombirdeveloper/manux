<?php

declare(strict_types=1);

namespace App\Plugins\AttachmentPlugin;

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

final class AttachmentPluginServiceProvider implements FeatureProviderInterface, MenuContributorInterface
{
    public function menuItems(): iterable
    {
        return [
            new AdminNavItem(
                key: 'attachments',
                routeName: 'admin.attachments.settings',
                labelKey: 'plugins.attachment.settings_title',
                iconClass: 'fa-paperclip',
                group: AdminNavGroup::CONTENT,
                order: 75,
                permission: SystemCapability::SETTINGS_VIEW->value,
                extensionNamespace: 'attachment',
                parentKey: 'content_tools',
            ),
        ];
    }
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('attachment', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Plugins\AttachmentPlugin\Services\AttachmentService::class, function () use ($context) {
            return new \App\Plugins\AttachmentPlugin\Services\AttachmentService(
                queue: $context->has(\App\Queue\QueueInterface::class) ? $context->get(\App\Queue\QueueInterface::class) : null
            );
        });
        $context->singleton(\App\Contracts\Attachment\AttachmentServiceInterface::class, function () use ($context) {
            return $context->get(\App\Plugins\AttachmentPlugin\Services\AttachmentService::class);
        });
        $context->singleton(\App\Plugins\AttachmentPlugin\Controllers\AdminAttachmentSettingsController::class, function () {
            return new \App\Plugins\AttachmentPlugin\Controllers\AdminAttachmentSettingsController();
        });
        $context->singleton(\App\Plugins\AttachmentPlugin\Controllers\AttachmentApiController::class, function () {
            return new \App\Plugins\AttachmentPlugin\Controllers\AttachmentApiController();
        });
    }

    public function boot(RuntimeContext $context): void
    {
        AttachmentPlugin::setAttached(true);
        foreach ($this->menuItems() as $item) {
            AdminNavigationRegistry::getDefaultInstance()->register($item);
        }
        \App\View\SlotRegistry::register('post.attachments', \App\Plugins\AttachmentPlugin\Components\AttachmentDisplayComponent::class);
        \App\View\SlotRegistry::register('thread.attachments', \App\Plugins\AttachmentPlugin\Components\AttachmentDisplayComponent::class);
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('AttachmentPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'attachment'));

        $apiFile = \App\Core\Path::plugin('AttachmentPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'attachment'));

        return $definitions;
    }

    public function translations(): array
    {
        return \App\Core\I18n\TranslationSourceRegistry::discoverDirectorySources(
            'attachment',
            \App\Core\Path::plugin('AttachmentPlugin', 'Resources/lang')
        );
    }

    public function middlewares(): array
    {
        return [];
    }

    public function views(): array
    {
        $viewDir = \App\Core\Path::plugin('AttachmentPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('attachment', 'plugin.attachment', $viewDir, [
  0 => 'admin/attachments/settings',
])];
        }

        return [];
    }
}
