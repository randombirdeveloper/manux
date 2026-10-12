<?php

declare(strict_types=1);

namespace App\Plugins\ContentShieldPlugin;

use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Path;
use App\Core\Routing\RouteFileLoader;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;
use Framework\Contracts\Extension\MigrationContributorInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;

final class ContentShieldPluginServiceProvider implements FeatureProviderInterface, MigrationContributorInterface
{
    public function migrations(): array
    {
        return [
            \App\Plugins\ContentShieldPlugin\Infrastructure\Migrations\CreateContentShieldTables::class,
        ];
    }
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('content_shield', FeatureType::PLUGIN, self::class, 115);
    }

    public function register(RegistrationContext $context): void
    {
    }

    public function boot(RuntimeContext $context): void
    {
    }

    public function routes(): array
    {
        return array_merge(
            RouteFileLoader::load(Path::plugin('ContentShieldPlugin', 'Infrastructure/Http/Routes/web.php'), RouteScope::WEB, 'content_shield'),
            RouteFileLoader::load(Path::plugin('ContentShieldPlugin', 'Infrastructure/Http/Routes/api.php'), RouteScope::API, 'content_shield')
        );
    }

    public function translations(): array
    {
        $sources = [];
        $locales = function_exists('supported_locales') ? supported_locales() : ['tr', 'en', 'de'];
        foreach ($locales as $locale) {
            $dir = Path::plugin('ContentShieldPlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('content_shield', $locale, $group, [], $file);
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
        $viewDir = Path::plugin('ContentShieldPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [
                new ViewSource('content_shield', 'plugin.content_shield', $viewDir, [
                    'admin/index',
                    'admin/rules',
                    'admin/whitelist',
                    'admin/sandbox',
                    'cards/warning_card',
                    'cards/blurred_content',
                ]),
            ];
        }

        return [];
    }
}
