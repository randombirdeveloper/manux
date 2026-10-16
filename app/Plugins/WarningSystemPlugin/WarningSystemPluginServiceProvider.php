<?php

declare(strict_types=1);

namespace App\Plugins\WarningSystemPlugin;

use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;

final class WarningSystemPluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('warning_system', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Plugins\WarningSystemPlugin\Controllers\AdminWarningController::class, function () use ($context) {
            $reasons = $context->has(\App\Modules\Moderation\Domain\Repository\WarningReasonRepositoryInterface::class)
                ? $context->get(\App\Modules\Moderation\Domain\Repository\WarningReasonRepositoryInterface::class)
                : null;
            $warnings = $context->has(\App\Modules\Moderation\Domain\Repository\WarningRepositoryInterface::class)
                ? $context->get(\App\Modules\Moderation\Domain\Repository\WarningRepositoryInterface::class)
                : null;
            return new \App\Plugins\WarningSystemPlugin\Controllers\AdminWarningController($reasons, null, null, $warnings);
        });
        $context->singleton(\App\Plugins\WarningSystemPlugin\Controllers\WarningApiController::class, function () use ($context) {
            $warnings = $context->has(\App\Modules\Moderation\Domain\Repository\WarningRepositoryInterface::class)
                ? $context->get(\App\Modules\Moderation\Domain\Repository\WarningRepositoryInterface::class)
                : null;
            $reasons = $context->has(\App\Modules\Moderation\Domain\Repository\WarningReasonRepositoryInterface::class)
                ? $context->get(\App\Modules\Moderation\Domain\Repository\WarningReasonRepositoryInterface::class)
                : null;
            return new \App\Plugins\WarningSystemPlugin\Controllers\WarningApiController($warnings, null, $reasons);
        });
    }

    public function boot(RuntimeContext $context): void
    {
        WarningSystemPlugin::setAttached(true);
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('WarningSystemPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'warning_system'));

        $apiFile = \App\Core\Path::plugin('WarningSystemPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'warning_system'));

        return $definitions;
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::plugin('WarningSystemPlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('warning_system', $locale, $group, [], $file);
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
        $viewDir = \App\Core\Path::plugin('WarningSystemPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('warning_system', 'plugin.warning_system', $viewDir, [
  0 => 'admin/warnings/index',
  1 => 'admin/warnings/edit_reason',
])];
        }

        return [];
    }
}
