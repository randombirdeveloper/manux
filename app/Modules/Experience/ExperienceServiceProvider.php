<?php

declare(strict_types=1);

namespace App\Modules\Experience;

use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use App\Modules\Experience\Infrastructure\Persistence\ExperienceRepositoryRegistrar;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;

final class ExperienceServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('experience', FeatureType::MODULE, self::class, 60);
    }

    public function register(RegistrationContext $context): void
    {
        ExperienceRepositoryRegistrar::register($context);
    }

    public function boot(RuntimeContext $context): void
    {
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\FileLoader::path('routes.experience.web');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, null));

        $apiFile = \App\Core\FileLoader::path('routes.experience.api');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, null));

        return $definitions;
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::app("Modules/Experience/Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('experience', $locale, $group, [], $file);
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
