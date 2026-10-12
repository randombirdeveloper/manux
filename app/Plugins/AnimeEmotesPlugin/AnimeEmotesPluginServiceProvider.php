<?php

declare(strict_types=1);

namespace App\Plugins\AnimeEmotesPlugin;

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

final class AnimeEmotesPluginServiceProvider implements FeatureProviderInterface, MigrationContributorInterface
{
    public function migrations(): array
    {
        return [
            \App\Plugins\AnimeEmotesPlugin\Infrastructure\Migrations\CreateAnimeEmotesTables::class,
        ];
    }
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('anime_emotes', FeatureType::PLUGIN, self::class, 110);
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
            RouteFileLoader::load(Path::plugin('AnimeEmotesPlugin', 'Infrastructure/Http/Routes/web.php'), RouteScope::WEB, 'anime_emotes'),
            RouteFileLoader::load(Path::plugin('AnimeEmotesPlugin', 'Infrastructure/Http/Routes/api.php'), RouteScope::API, 'anime_emotes')
        );
    }

    public function translations(): array
    {
        $sources = [];
        $locales = function_exists('supported_locales') ? supported_locales() : ['tr', 'en', 'de'];
        foreach ($locales as $locale) {
            $dir = Path::plugin('AnimeEmotesPlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('anime_emotes', $locale, $group, [], $file);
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
        $viewDir = Path::plugin('AnimeEmotesPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [
                new ViewSource('anime_emotes', 'plugin.anime_emotes', $viewDir, [
                    'admin/index',
                    'admin/form',
                    'admin/categories',
                    'partials/picker_modal',
                ]),
            ];
        }

        return [];
    }
}
