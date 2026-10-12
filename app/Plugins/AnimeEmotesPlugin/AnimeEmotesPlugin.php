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
use App\Plugins\ConfigurablePluginInterface;
use App\Plugins\PluginInterface;
use App\View\TemplateEngine;
use App\View\Theme\ThemeHookEngine;

final class AnimeEmotesPlugin implements PluginInterface, ConfigurablePluginInterface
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
        $container->singleton(AnimeEmoteRepositoryInterface::class, function () use ($container) {
            $conn = $container->has(\App\Database\Connection::class) ? $container->get(\App\Database\Connection::class) : null;
            return new PdoAnimeEmoteRepository($conn);
        });

        $container->singleton(EmoteCatalogService::class, function () use ($container) {
            $repo = $container->get(AnimeEmoteRepositoryInterface::class);
            return new EmoteCatalogService($repo);
        });

        $container->singleton(EmoteParser::class, function () use ($container) {
            $catalog = $container->get(EmoteCatalogService::class);
            return new EmoteParser($catalog);
        });

        $container->singleton(EmoteUploader::class, function () {
            return new EmoteUploader();
        });

        $container->singleton(AdminAnimeEmotesController::class, function () use ($container) {
            return new AdminAnimeEmotesController(
                $container->get(AnimeEmoteRepositoryInterface::class),
                $container->get(EmoteCatalogService::class),
                $container->get(EmoteUploader::class),
                $container->has(TemplateEngine::class) ? $container->get(TemplateEngine::class) : null
            );
        });

        $container->singleton(AnimeEmotesApiController::class, function () use ($container) {
            return new AnimeEmotesApiController($container->get(EmoteCatalogService::class));
        });
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        if ($container->has(Router::class)) {
            $this->registerRoutes($container->get(Router::class));
        }

        $this->registerHooksAndFilters($container);
    }

    public function registerRoutes(Router $router): void
    {
        if (!self::$attached) {
            return;
        }

        $router->get('/admin/anime-emotes', [AdminAnimeEmotesController::class, 'index'], [], 'admin.anime_emotes.index');
        $router->get('/admin/anime-emotes/create', [AdminAnimeEmotesController::class, 'create'], [], 'admin.anime_emotes.create');
        $router->post('/admin/anime-emotes/store', [AdminAnimeEmotesController::class, 'store'], [], 'admin.anime_emotes.store');
        $router->get('/admin/anime-emotes/edit/{id}', [AdminAnimeEmotesController::class, 'edit'], [], 'admin.anime_emotes.edit');
        $router->post('/admin/anime-emotes/update/{id}', [AdminAnimeEmotesController::class, 'update'], [], 'admin.anime_emotes.update');
        $router->delete('/admin/anime-emotes/delete/{id}', [AdminAnimeEmotesController::class, 'destroy'], [], 'admin.anime_emotes.delete');

        $router->get('/admin/anime-emotes/categories', [AdminAnimeEmotesController::class, 'categories'], [], 'admin.anime_emotes.categories');
        $router->post('/admin/anime-emotes/categories/store', [AdminAnimeEmotesController::class, 'storeCategory'], [], 'admin.anime_emotes.categories.store');
        $router->delete('/admin/anime-emotes/categories/delete/{id}', [AdminAnimeEmotesController::class, 'destroyCategory'], [], 'admin.anime_emotes.categories.delete');
        $router->post('/admin/anime-emotes/reorder', [AdminAnimeEmotesController::class, 'reorder'], [], 'admin.anime_emotes.reorder');

        $router->get('/api/v1/emotes/catalog', [AnimeEmotesApiController::class, 'catalog'], [], 'api.v1.emotes.catalog');
        $router->get('/api/v1/emotes/search', [AnimeEmotesApiController::class, 'search'], [], 'api.v1.emotes.search');
    }

    private function registerHooksAndFilters(Container $container): void
    {
        $hookEngine = ThemeHookEngine::getInstance();
        $buttonCallback = function (mixed ...$args): string {
            if (!self::$attached) {
                return '';
            }
            $targetInputId = is_array($args) && isset($args[0]) && is_string($args[0]) ? $args[0] : '';
            $options = is_array($args) && isset($args[1]) && is_array($args[1]) ? $args[1] : [];
            $showLabel = !empty($options['show_label']);
            $title = (string)__('anime_emotes.picker_btn_title');
            $label = (string)__('anime_emotes.picker_btn_label');
            if ($label === 'anime_emotes.picker_btn_label') {
                $label = $title;
            }
            $labelHtml = $showLabel ? '<span class="wysiwyg-btn__label">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span>' : '';
            return sprintf(
                '<button type="button" class="btn btn--ghost btn--sm wysiwyg-btn inline-flex items-center justify-center text-primary hover:text-primary-hover hover:bg-primary-subtle transition-colors" data-anime-emotes-trigger="true" %s title="%s" aria-label="%s"><i class="fa-solid fa-wand-magic-sparkles text-xs" aria-hidden="true"></i>%s</button>',
                $targetInputId !== '' ? 'data-target-input="' . htmlspecialchars($targetInputId, ENT_QUOTES, 'UTF-8') . '"' : '',
                htmlspecialchars($title, ENT_QUOTES, 'UTF-8'),
                htmlspecialchars($title, ENT_QUOTES, 'UTF-8'),
                $labelHtml
            );
        };

        $hookEngine->addHook('threads_editor_toolbar', $buttonCallback);
        $hookEngine->addHook('reply_editor_toolbar', $buttonCallback);
        $hookEngine->addHook('blog_comment_toolbar', $buttonCallback);

        $hookEngine->addHook('anime_emotes_head', function (): string {
            if (!self::$attached) {
                return '';
            }
            return '<link rel="stylesheet" href="/assets/plugins/anime-emotes/css/anime-emotes.css">' . "\n" .
                   '<script defer src="/assets/plugins/anime-emotes/js/anime-emotes-picker.js"></script>' . "\n";
        });

        $parser = $container->has(EmoteParser::class) ? $container->get(EmoteParser::class) : null;
        if ($parser !== null) {
            Hook::addFilter('post.content.filter', function (string $content, array $context = []) use ($parser): string {
                if (!self::$attached) {
                    return $content;
                }
                $tenantId = (string)($context['tenant_id'] ?? 'default');
                return $parser->parse($content, $tenantId);
            }, 10, 'anime_emotes');

            Hook::addFilter('blog.comment.content.filter', function (string $content, array $context = []) use ($parser): string {
                if (!self::$attached) {
                    return $content;
                }
                $tenantId = (string)($context['tenant_id'] ?? 'default');
                return $parser->parse($content, $tenantId);
            }, 10, 'anime_emotes');
        }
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
        return [
            CreateAnimeEmotesTables::class,
        ];
    }

    public function getConfigSchema(): array
    {
        return [
            'default_per_page' => [
                'type' => 'number',
                'label' => 'anime_emotes.config_per_page',
                'default' => 50,
            ],
            'enable_gifs' => [
                'type' => 'boolean',
                'label' => 'anime_emotes.config_enable_gifs',
                'default' => true,
            ],
        ];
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
