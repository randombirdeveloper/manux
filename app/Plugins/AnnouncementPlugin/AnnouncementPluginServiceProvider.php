<?php

declare(strict_types=1);

namespace App\Plugins\AnnouncementPlugin;

use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;

final class AnnouncementPluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('announcement', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
    }

    public function boot(RuntimeContext $context): void
    {
        AnnouncementPlugin::setAttached(true);

        \App\View\Theme\ThemeHookEngine::getInstance()->addHook('site_announcement_banner', function (mixed $message = null, string $type = 'info'): string {
            if (!AnnouncementPlugin::isAttached() || empty($message)) {
                return '';
            }

            $safeMsg = htmlspecialchars((string)$message, ENT_QUOTES, 'UTF-8');
            $safeType = htmlspecialchars($type, ENT_QUOTES, 'UTF-8');

            return "<div class=\"announcement-banner p-4 mb-6 rounded-2xl bg-brand-500/10 border border-brand-500/30 text-white flex items-center justify-between shadow-sm\" data-banner-type=\"{$safeType}\">
                <div class=\"flex items-center gap-3\">
                    <i class=\"fa-solid fa-bullhorn text-brand-400\"></i>
                    <span class=\"text-sm font-medium\">{$safeMsg}</span>
                </div>
            </div>";
        });
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('AnnouncementPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'announcement'));

        $apiFile = \App\Core\Path::plugin('AnnouncementPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'announcement'));

        return $definitions;
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::plugin('AnnouncementPlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('announcement', $locale, $group, [], $file);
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
        $viewDir = \App\Core\Path::plugin('AnnouncementPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('announcement', 'plugin.announcement', $viewDir, [
  0 => 'admin/announcements/index',
])];
        }

        return [];
    }
}
