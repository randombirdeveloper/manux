<?php

declare(strict_types=1);

namespace App\Plugins\SimilarTopicDetectorPlugin;

use App\Application\Contracts\SimilarTopicFinderInterface;
use App\Core\Container;
use App\Http\Controllers\Api\V1\SimilarTopicApiController;
use App\Http\Router;
use App\Infrastructure\Services\DefaultSimilarTopicFinder;

class SimilarTopicDetectorPlugin
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.similar_topics.name');
    }

    public function getSlug(): string
    {
        return 'similar_topics';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.similar_topics.author');
    }

    public function getDescription(): string
    {
        return __('plugins.similar_topics.description');
    }

    public function register(Container $container): void
    {
        (new SimilarTopicDetectorPluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        (new SimilarTopicDetectorPluginServiceProvider())->boot($container);

        if ($container->has(Router::class)) {
            $router = $container->get(Router::class);
            $this->registerRoutes($router);
        }
    }

    public function registerRoutes(Router $router): void
    {
        if (!self::$attached) {
            return;
        }

        $router->get('/api/v1/topics/similar', [SimilarTopicApiController::class, 'search']);
    }

    public static function setAttached(bool $attached): void
    {
        self::$attached = $attached;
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
