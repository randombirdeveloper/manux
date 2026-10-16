<?php

declare(strict_types=1);

namespace App\Plugins\SocialMediaPlugin;

use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;

final class SocialMediaPluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('social_media', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Http\Controllers\Admin\AdminSocialController::class, function () use ($context) {
            $settingsManager = $context->get(\App\Settings\SettingsSchemaManager::class);
            $translator = $context->get(\App\I18n\Translator::class);
            $responder = $context->get(\App\Http\Responders\AdminResponder::class);

            return new \App\Http\Controllers\Admin\AdminSocialController(
                new \App\Application\Admin\Social\SocialLinkService($settingsManager),
                $responder,
                $translator
            );
        });
    }

    public function boot(RuntimeContext $context): void
    {
        if (class_exists(SocialMediaPlugin::class)) {
            SocialMediaPlugin::bootPlugin();
        }
        $themeHooks = \App\View\Theme\ThemeHookEngine::getInstance();
        if (!$themeHooks->hasHook('footer_social')) {
            $themeHooks->addHook('footer_social', function (): string {
                return self::render();
            });

            $themeHooks->addHook('header_social', function (): string {
                return self::render('header');
            });
        }

        \App\Events\Hook::addAction('theme_footer_social', function (): void {
            echo self::render();
        });

        \App\View\WidgetRegion::registerWidget('footer', function (): string {
            return self::render();
        });

        \App\View\WidgetRegion::registerWidget('footer_social', function (): string {
            return self::render();
        });

        \App\View\ShortcodeEngine::register('social_links', function (array $params = []): string {
            $variant = (string)($params['variant'] ?? 'default');
            return self::render($variant);
        });
    }

    public static function render(string $variant = 'footer'): string
    {
        $links = function_exists('social_links') ? social_links() : [];
        if (empty($links)) {
            return '';
        }

        return \App\Core\FileLoader::capture('plugin.social_media.views.links', [
            'links' => $links,
            'variant' => $variant,
        ]);
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('SocialMediaPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'social_media'));

        $apiFile = \App\Core\Path::plugin('SocialMediaPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'social_media'));

        return $definitions;
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::plugin('SocialMediaPlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('social_media', $locale, $group, [], $file);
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
        $viewDir = \App\Core\Path::plugin('SocialMediaPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('social_media', 'plugin.social_media', $viewDir, [
  0 => 'admin/social/index',
  1 => 'admin/social/add',
  2 => 'admin/social/edit',
])];
        }

        return [];
    }
}
