<?php

declare(strict_types=1);

namespace App\Plugins\DirectMessagePlugin;

use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;

final class DirectMessagePluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('direct_message', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Http\Controllers\Api\V1\DmChatApiController::class, function () {
            return new \App\Http\Controllers\Api\V1\DmChatApiController();
        });
    }

    public function boot(RuntimeContext $context): void
    {
        DirectMessagePlugin::setAttached(true);

        \App\View\Theme\ThemeHookEngine::getInstance()->addHook('dm_popover', function (): string {
            if (!DirectMessagePlugin::isAttached()) {
                return '';
            }

            $chatTitle = __('plugins.direct_message.chat_title');
            $newMsgLabel = __('plugins.direct_message.new_message');
            $typePlaceholder = __('plugins.direct_message.type_message');
            $sendLabel = __('plugins.direct_message.send');

            return \App\Core\FileLoader::capture('plugin.direct_message.views.chat_popover', [
                'chatTitle' => $chatTitle,
                'newMsgLabel' => $newMsgLabel,
                'typePlaceholder' => $typePlaceholder,
                'sendLabel' => $sendLabel,
            ]);
        });
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('DirectMessagePlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'direct_message'));

        $apiFile = \App\Core\Path::plugin('DirectMessagePlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'direct_message'));

        $actionsFile = \App\Core\Path::plugin('DirectMessagePlugin', 'Infrastructure/Http/Routes/api_actions.php');
        if (file_exists($actionsFile)) {
            $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($actionsFile, RouteScope::API, 'direct_message'));
        }

        return $definitions;
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::plugin('DirectMessagePlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('direct_message', $locale, $group, [], $file);
                }
            }
        }

        return $sources;
    }

    public function middlewares(): array
    {
        return [];
    }

    public function views(): array
    {
        $viewDir = \App\Core\Path::plugin('DirectMessagePlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('direct_message', 'plugin.direct_message', $viewDir, [
])];
        }

        return [];
    }
}
