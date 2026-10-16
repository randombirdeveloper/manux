<?php

declare(strict_types=1);

namespace App\Plugins\LiveInteractionsPlugin;

use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;

final class LiveInteractionsPluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('live_interactions', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(LiveTopicRegistry::class, function () {
            $baseUrl = (string)($_ENV['APP_URL'] ?? 'http://localhost:8080');
            return new LiveTopicRegistry($baseUrl);
        });
        $context->singleton(\App\Plugins\LiveInteractionsPlugin\Controllers\LiveInteractionsController::class, function () use ($context) {
            return new \App\Plugins\LiveInteractionsPlugin\Controllers\LiveInteractionsController(
                $context->get(\App\Realtime\BroadcastManager::class),
                $context->get(LiveTopicRegistry::class)
            );
        });
        \App\Events\Hook::addAction('vote.cast', function (object $vote) use ($context): void {
            if (($vote->votable_type ?? '') !== 'post') {
                return;
            }
            $post = $context->get(\App\Modules\Forum\Domain\Repository\PostRepositoryInterface::class)->find((int)($vote->votable_id ?? 0));
            if (!$post instanceof \App\Domain\Entities\Post) {
                return;
            }
            $score = $context->get(\App\Modules\Engagement\Domain\Repository\VoteRepositoryInterface::class)->sumByTarget('post', (int)$post->id);
            $context->get(\App\Realtime\BroadcastManager::class)->publish(
                $context->get(LiveTopicRegistry::class)->thread($post->thread_id, 'votes'),
                ['event' => 'vote_updated', 'thread_id' => $post->thread_id, 'post_id' => $post->id, 'score' => $score]
            );
        });
    }

    public function boot(RuntimeContext $context): void
    {
        LiveInteractionsPlugin::setAttached(true);
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('LiveInteractionsPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'live_interactions'));

        $apiFile = \App\Core\Path::plugin('LiveInteractionsPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'live_interactions'));

        return $definitions;
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::plugin('LiveInteractionsPlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('live_interactions', $locale, $group, [], $file);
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
        $viewDir = \App\Core\Path::plugin('LiveInteractionsPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('live_interactions', 'plugin.live_interactions', $viewDir, [
])];
        }

        return [];
    }
}
