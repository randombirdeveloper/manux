<?php

declare(strict_types=1);

namespace App\Plugins\LiveInteractionsPlugin;

use App\Core\Container;
use App\Plugins\LiveInteractionsPlugin\Controllers\LiveInteractionsController;
use App\Plugins\PluginInterface;
use App\Realtime\BroadcastManager;
use App\Realtime\MercureTopicRegistry;
use App\Modules\Engagement\Domain\Repository\VoteRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Domain\Entities\Post;
use App\Events\Hook;

final class LiveInteractionsPlugin implements PluginInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.live_interactions.name');
    }

    public function getSlug(): string
    {
        return 'live_interactions';
    }

    public function getVersion(): string
    {
        return '2.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.live_interactions.author');
    }

    public function getDescription(): string
    {
        return __('plugins.live_interactions.description');
    }

    public function register(Container $container): void
    {
        $container->singleton(MercureTopicRegistry::class, function () {
            $baseUrl = (string)($_ENV['APP_URL'] ?? 'http://localhost:8080');
            return new MercureTopicRegistry($baseUrl);
        });
        $container->singleton(LiveInteractionsController::class, function () use ($container) {
            return new LiveInteractionsController(
                $container->get(BroadcastManager::class),
                $container->get(MercureTopicRegistry::class)
            );
        });
        Hook::addAction('vote.cast', function (object $vote) use ($container): void {
            if (($vote->votable_type ?? '') !== 'post') {
                return;
            }
            $post = $container->get(PostRepositoryInterface::class)->find((int)($vote->votable_id ?? 0));
            if (!$post instanceof Post) {
                return;
            }
            $score = $container->get(VoteRepositoryInterface::class)->sumByTarget('post', (int)$post->id);
            $container->get(BroadcastManager::class)->publish(
                $container->get(MercureTopicRegistry::class)->thread($post->thread_id, 'votes'),
                ['event' => 'vote_updated', 'thread_id' => $post->thread_id, 'post_id' => $post->id, 'score' => $score]
            );
        });
    }

    public function boot(Container $container): void
    {
        self::$attached = true;
    }

    public function detach(): void
    {
        self::$attached = false;
    }

    public static function isAttached(): bool
    {
        return self::$attached;
    }

    public function getMigrations(): array
    {
        return [];
    }
}
