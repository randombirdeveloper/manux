<?php

declare(strict_types=1);

namespace App\Plugins\AiModeratorPlugin;

use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;

final class AiModeratorPluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('ai_moderator', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Moderation\Adapters\RuleBasedModeratorAdapter::class, function () {
            return new \App\Moderation\Adapters\RuleBasedModeratorAdapter();
        });

        $context->singleton(\App\Moderation\Services\QuarantineService::class, function () {
            return new \App\Moderation\Services\QuarantineService();
        });

        $context->singleton(\App\Application\Contracts\AiModeratorInterface::class, \App\Infrastructure\Services\DefaultAiModerator::class);

        $context->singleton(\App\Plugins\AiModeratorPlugin\Controllers\AiModeratorApiController::class, function () use ($context) {
            return new \App\Plugins\AiModeratorPlugin\Controllers\AiModeratorApiController(
                $context->get(\App\Moderation\Adapters\RuleBasedModeratorAdapter::class),
                $context->get(\App\Moderation\Services\QuarantineService::class),
                $context->get(\App\Application\Contracts\AiModeratorInterface::class)
            );
        });
    }

    public function boot(RuntimeContext $context): void
    {
        AiModeratorPlugin::setAttached(true);
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('AiModeratorPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'ai_moderator'));

        $apiFile = \App\Core\Path::plugin('AiModeratorPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'ai_moderator'));

        return $definitions;
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::plugin('AiModeratorPlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('ai_moderator', $locale, $group, [], $file);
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
        $viewDir = \App\Core\Path::plugin('AiModeratorPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('ai_moderator', 'plugin.ai_moderator', $viewDir, [
])];
        }

        return [];
    }
}
