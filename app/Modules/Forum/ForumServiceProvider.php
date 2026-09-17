<?php

declare(strict_types=1);

namespace App\Modules\Forum;

use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use App\Modules\Forum\Infrastructure\Persistence\ForumRepositoryRegistrar;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;

final class ForumServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('forum', FeatureType::MODULE, self::class, 10);
    }

    public function register(RegistrationContext $context): void
    {
        ForumRepositoryRegistrar::register($context);
    }

    public function boot(RuntimeContext $context): void
    {
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\FileLoader::path('routes.forum.web');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, null));

        $apiFile = \App\Core\FileLoader::path('routes.forum.api');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, null));

        return $definitions;
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::app("Modules/Forum/Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('forum', $locale, $group, [], $file);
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
        return [];
    }
}
