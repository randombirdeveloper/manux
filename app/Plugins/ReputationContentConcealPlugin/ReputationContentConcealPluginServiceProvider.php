<?php

declare(strict_types=1);

namespace App\Plugins\ReputationContentConcealPlugin;

use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;

final class ReputationContentConcealPluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('reputation_conceal', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Plugins\ReputationContentConcealPlugin\Services\ConcealEngine::class, function () {
            return new \App\Plugins\ReputationContentConcealPlugin\Services\ConcealEngine();
        });
        $context->singleton(\App\Plugins\ReputationContentConcealPlugin\Controllers\AdminConcealSettingsController::class, function () {
            return new \App\Plugins\ReputationContentConcealPlugin\Controllers\AdminConcealSettingsController();
        });
    }

    public function boot(RuntimeContext $context): void
    {
        ReputationContentConcealPlugin::setAttached(true);

        $engine = $context->has(\App\Plugins\ReputationContentConcealPlugin\Services\ConcealEngine::class)
            ? $context->get(\App\Plugins\ReputationContentConcealPlugin\Services\ConcealEngine::class)
            : new \App\Plugins\ReputationContentConcealPlugin\Services\ConcealEngine();

        \App\Events\Hook::addFilter('post.content.filter', function (string $content, array $ctx = []) use ($engine): string {
            if (!ReputationContentConcealPlugin::isAttached()) {
                return $content;
            }
            $rep = (int)($ctx['viewer_reputation'] ?? ($_SESSION['reputation'] ?? 0));
            $roleId = (int)($ctx['viewer_role_id'] ?? ($_SESSION['role_id'] ?? \App\Domain\Enums\UserRole::GUEST->value));
            return $engine->filterContent($content, $rep, $roleId);
        });

        \App\View\ShortcodeEngine::register('hide', function (array $params, string $content) use ($engine): string {
            if (!ReputationContentConcealPlugin::isAttached()) {
                return $content;
            }
            $rep = (int)($_SESSION['reputation'] ?? 0);
            $roleId = (int)($_SESSION['role_id'] ?? \App\Domain\Enums\UserRole::GUEST->value);
            $score = (int)($params['score'] ?? ($params['rep'] ?? 50));
            return $engine->filterContent("[hide score={$score}]{$content}[/hide]", $rep, $roleId);
        });
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('ReputationContentConcealPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'reputation_conceal'));

        $apiFile = \App\Core\Path::plugin('ReputationContentConcealPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'reputation_conceal'));

        return $definitions;
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::plugin('ReputationContentConcealPlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('reputation_conceal', $locale, $group, [], $file);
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
        $viewDir = \App\Core\Path::plugin('ReputationContentConcealPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('reputation_conceal', 'plugin.reputation_conceal', $viewDir, [
  0 => 'admin/conceal/settings',
])];
        }

        return [];
    }
}
