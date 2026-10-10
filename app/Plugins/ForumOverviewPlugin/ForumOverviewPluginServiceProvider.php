<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin;

use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Plugins\ForumOverviewPlugin\Migrations\CreateForumOverviewSettingsTable;
use Framework\Contracts\Extension\MigrationContributorInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;

final class ForumOverviewPluginServiceProvider implements FeatureProviderInterface, MigrationContributorInterface
{
    public function migrations(): array
    {
        return [
            CreateForumOverviewSettingsTable::class,
        ];
    }

    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('forum_overview', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        ForumOverviewRegistrar::registerServices($context);
    }

    public function boot(RuntimeContext $context): void
    {
        ForumOverviewRegistrar::bootServices($context);
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('ForumOverviewPlugin', 'Infrastructure/Http/Routes/web.php');
        if (file_exists($webFile)) {
            $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, \App\Core\Routing\RouteScope::WEB, 'forum_overview'));
        }

        return $definitions;
    }

    public function translations(): array
    {
        $sources = [];
        $locales = function_exists('supported_locales') ? supported_locales() : ['en', 'tr', 'de'];
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::plugin('ForumOverviewPlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new \App\Core\I18n\TranslationSource('forum_overview', $locale, $group, [], $file);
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
        $viewDir = \App\Core\Path::plugin('ForumOverviewPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [
                new \App\Core\View\ViewSource('forum_overview', 'plugin.forum_overview', $viewDir, [
                    'admin/plugins/forum_overview',
                    'forum-overview',
                    'forum_overview',
                ]),
            ];
        }

        return [];
    }
}
