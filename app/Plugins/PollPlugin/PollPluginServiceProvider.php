<?php

declare(strict_types=1);

namespace App\Plugins\PollPlugin;

use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;

final class PollPluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('poll', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
    }

    public function boot(RuntimeContext $context): void
    {
        \App\View\SlotRegistry::register('thread.composer.after_content', \App\Plugins\PollPlugin\Components\ThreadPollComposerComponent::class, 10, [], 'poll');
        \App\View\SlotRegistry::register('thread.detail.header_actions', \App\Plugins\PollPlugin\Components\ThreadPollHeaderActionComponent::class, 10, [], 'poll');
        \App\View\SlotRegistry::register('thread.detail.before_posts', \App\Plugins\PollPlugin\Components\ThreadPollCardComponent::class, 10, [], 'poll');
        \App\View\SlotRegistry::register('thread.detail.modals', \App\Plugins\PollPlugin\Components\ThreadPollModalComponent::class, 10, [], 'poll');
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('PollPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'poll'));

        $apiFile = \App\Core\Path::plugin('PollPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'poll'));

        return $definitions;
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::plugin('PollPlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('poll', $locale, $group, [], $file);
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
        $viewDir = \App\Core\Path::plugin('PollPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('poll', 'plugin.poll', $viewDir, array (
  0 => 'admin/polls/index',
  1 => 'admin/polls/add',
  2 => 'admin/polls/edit',
))];
        }

        return [];
    }
}
