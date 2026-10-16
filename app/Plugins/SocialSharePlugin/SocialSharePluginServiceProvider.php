<?php

declare(strict_types=1);

namespace App\Plugins\SocialSharePlugin;

use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Plugins\SocialSharePlugin\Services\SocialShareService;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;

final class SocialSharePluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('social_share', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(SocialShareService::class, function () {
            return new SocialShareService();
        });
    }

    public function routes(): array
    {
        return [];
    }

    public function translations(): array
    {
        $sources = [];
        $locales = function_exists('supported_locales') ? supported_locales() : ['en', 'tr', 'de'];
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::plugin('SocialSharePlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('social_share', $locale, $group, [], $file);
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

    public function boot(RuntimeContext $context): void
    {
        SocialSharePlugin::setAttached(true);
    }

    public static function render(string $url, string $title): string
    {
        $service = function_exists('app') && app()->has(SocialShareService::class)
            ? app(SocialShareService::class)
            : new SocialShareService();

        return $service->renderDropdown($url, $title);
    }
}
