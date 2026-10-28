<?php

declare(strict_types=1);

namespace App\Plugins\AnimeEmotesPlugin;

use App\Core\Container;
use App\Events\Hook;
use App\Http\Router;
use App\Plugins\AnimeEmotesPlugin\Controllers\AdminAnimeEmotesController;
use App\Plugins\AnimeEmotesPlugin\Controllers\AnimeEmotesApiController;
use App\Plugins\AnimeEmotesPlugin\Domain\AnimeEmoteRepositoryInterface;
use App\Plugins\AnimeEmotesPlugin\Infrastructure\Migrations\CreateAnimeEmotesTables;
use App\Plugins\AnimeEmotesPlugin\Infrastructure\Persistence\PdoAnimeEmoteRepository;
use App\Plugins\AnimeEmotesPlugin\Services\EmoteCatalogService;
use App\Plugins\AnimeEmotesPlugin\Services\EmoteParser;
use App\Plugins\AnimeEmotesPlugin\Services\EmoteUploader;
use App\View\TemplateEngine;
use App\View\Theme\ThemeHookEngine;

final class AnimeEmotesPlugin
{
    private static bool $attached = false;

    public function getName(): string
    {
        return (string)__('plugins.anime_emotes.name');
    }

    public function getSlug(): string
    {
        return 'anime_emotes';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return (string)__('plugins.anime_emotes.author');
    }

    public function getDescription(): string
    {
        return (string)__('plugins.anime_emotes.description');
    }

    public function register(Container $container): void
    {
        (new AnimeEmotesPluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        if ($container->has(Router::class)) {
            $this->registerRoutes($container->get(Router::class));
        }

        (new AnimeEmotesPluginServiceProvider())->boot($container);
    }

    public function registerRoutes(Router $router): void
    {
        if (!self::$attached) {
            return;
        }

        $adminMw = [\App\Http\Middlewares\AdminAuthMiddleware::class];
        $router->get('/admin/anime-emotes', [AdminAnimeEmotesController::class, 'index'], $adminMw, 'admin.anime_emotes.index');
        $router->get('/admin/anime-emotes/create', [AdminAnimeEmotesController::class, 'create'], $adminMw, 'admin.anime_emotes.create');
        $router->post('/admin/anime-emotes/store', [AdminAnimeEmotesController::class, 'store'], $adminMw, 'admin.anime_emotes.store');
        $router->get('/admin/anime-emotes/edit/{id}', [AdminAnimeEmotesController::class, 'edit'], $adminMw, 'admin.anime_emotes.edit');
        $router->post('/admin/anime-emotes/update/{id}', [AdminAnimeEmotesController::class, 'update'], $adminMw, 'admin.anime_emotes.update');
        $router->delete('/admin/anime-emotes/delete/{id}', [AdminAnimeEmotesController::class, 'destroy'], $adminMw, 'admin.anime_emotes.delete');

        $router->get('/admin/anime-emotes/categories', [AdminAnimeEmotesController::class, 'categories'], $adminMw, 'admin.anime_emotes.categories');
        $router->post('/admin/anime-emotes/categories/store', [AdminAnimeEmotesController::class, 'storeCategory'], $adminMw, 'admin.anime_emotes.categories.store');
        $router->delete('/admin/anime-emotes/categories/delete/{id}', [AdminAnimeEmotesController::class, 'destroyCategory'], $adminMw, 'admin.anime_emotes.categories.delete');
        $router->post('/admin/anime-emotes/reorder', [AdminAnimeEmotesController::class, 'reorder'], $adminMw, 'admin.anime_emotes.reorder');

        $router->get('/api/v1/emotes/catalog', [AnimeEmotesApiController::class, 'catalog'], [], 'api.v1.emotes.catalog');
        $router->get('/api/v1/emotes/search', [AnimeEmotesApiController::class, 'search'], [], 'api.v1.emotes.search');
    }

    public static function setAttached(bool $attached): void
    {
        self::$attached = $attached;
    }

    public function detach(): void
    {
        self::$attached = false;
        Hook::removeHooksByOwner('anime_emotes');
    }

    public static function isAttached(): bool
    {
        return self::$attached;
    }

    public function getMigrations(): array
    {
        return (new AnimeEmotesPluginServiceProvider())->migrations();
    }

    public function getConfigSchema(): array
    {
        return (new AnimeEmotesPluginServiceProvider())->getConfigSchema();
    }

    public function getSettings(): array
    {
        return [];
    }

    public function getSettingsRouteName(): string
    {
        return 'admin.anime_emotes.index';
    }
}
