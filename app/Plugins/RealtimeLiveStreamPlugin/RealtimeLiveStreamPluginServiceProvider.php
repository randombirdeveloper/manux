<?php

declare(strict_types=1);

namespace App\Plugins\RealtimeLiveStreamPlugin;

use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;

final class RealtimeLiveStreamPluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('realtime_stream', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Application\Contracts\RealtimeStreamProviderInterface::class, \App\Infrastructure\Services\DefaultRealtimeStreamProvider::class);
        $context->singleton(\App\Http\Controllers\Api\V1\RealtimeStreamApiController::class, function () {
            return new \App\Http\Controllers\Api\V1\RealtimeStreamApiController();
        });
    }

    public function boot(RuntimeContext $context): void
    {
        RealtimeLiveStreamPlugin::setAttached(true);
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('RealtimeLiveStreamPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'realtime_stream'));

        $apiFile = \App\Core\Path::plugin('RealtimeLiveStreamPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'realtime_stream'));

        return $definitions;
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::plugin('RealtimeLiveStreamPlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('realtime_stream', $locale, $group, [], $file);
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
        $viewDir = \App\Core\Path::plugin('RealtimeLiveStreamPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('realtime_stream', 'plugin.realtime_stream', $viewDir, [
])];
        }

        return [];
    }
}
