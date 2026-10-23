<?php

declare(strict_types=1);

namespace App\Plugins\MentionPlugin;

use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;

final class MentionPluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('mention', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Plugins\MentionPlugin\Services\MentionNotificationService::class, function () use ($context) {
            $users = $context->has(\App\Domain\Repositories\UserRepositoryInterface::class)
                ? $context->get(\App\Domain\Repositories\UserRepositoryInterface::class)
                : null;
            return new \App\Plugins\MentionPlugin\Services\MentionNotificationService($users);
        });
    }

    public function boot(RuntimeContext $context): void
    {
        MentionPlugin::setAttached(true);

        \App\Events\Hook::addFilter('post.content.filter', function (string $content) use ($context): string {
            if (!MentionPlugin::isAttached() || !str_contains($content, '@')) {
                return $content;
            }
            $service = $context->has(\App\Plugins\MentionPlugin\Services\MentionNotificationService::class)
                ? $context->get(\App\Plugins\MentionPlugin\Services\MentionNotificationService::class)
                : new \App\Plugins\MentionPlugin\Services\MentionNotificationService();
            return $service->renderMentions($content);
        }, 20);
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('MentionPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'mention'));

        $apiFile = \App\Core\Path::plugin('MentionPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'mention'));

        return $definitions;
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::plugin('MentionPlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('mention', $locale, $group, [], $file);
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
        $viewDir = \App\Core\Path::plugin('MentionPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('mention', 'plugin.mention', $viewDir, [
])];
        }

        return [];
    }
}
