<?php

declare(strict_types=1);

namespace App\Plugins\AnimeEmotesPlugin;

use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Path;
use App\Core\Routing\RouteFileLoader;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;
use App\Domain\Enums\AdminNavGroup;
use App\Navigation\AdminNavItem;
use App\Navigation\AdminNavigationRegistry;
use App\Domain\Enums\SystemCapability;
use Framework\Contracts\Extension\ExtensionConfigSchemaInterface;
use Framework\Contracts\Extension\MenuContributorInterface;
use Framework\Contracts\Extension\MigrationContributorInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;

final class AnimeEmotesPluginServiceProvider implements FeatureProviderInterface, MigrationContributorInterface, ExtensionConfigSchemaInterface, MenuContributorInterface
{
    public function menuItems(): iterable
    {
        return [
            new AdminNavItem(
                key: 'anime_emotes',
                routeName: 'admin.anime_emotes.index',
                labelKey: 'anime_emotes.admin_title',
                iconClass: 'fa-face-smile-wink',
                group: AdminNavGroup::CONTENT,
                order: 70,
                permission: SystemCapability::SETTINGS_VIEW->value,
                extensionNamespace: 'anime_emotes',
                parentKey: 'content_tools',
            ),
        ];
    }
    public function migrations(): array
    {
        return [
            \App\Plugins\AnimeEmotesPlugin\Infrastructure\Migrations\CreateAnimeEmotesTables::class,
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

    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('anime_emotes', FeatureType::PLUGIN, self::class, 110);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Plugins\AnimeEmotesPlugin\Domain\AnimeEmoteRepositoryInterface::class, function () use ($context) {
            $conn = $context->has(\App\Database\Connection::class) ? $context->get(\App\Database\Connection::class) : null;
            return new \App\Plugins\AnimeEmotesPlugin\Infrastructure\Persistence\PdoAnimeEmoteRepository($conn);
        });

        $context->singleton(\App\Plugins\AnimeEmotesPlugin\Services\EmoteCatalogService::class, function () use ($context) {
            $repo = $context->get(\App\Plugins\AnimeEmotesPlugin\Domain\AnimeEmoteRepositoryInterface::class);
            return new \App\Plugins\AnimeEmotesPlugin\Services\EmoteCatalogService($repo);
        });

        $context->singleton(\App\Plugins\AnimeEmotesPlugin\Services\EmoteParser::class, function () use ($context) {
            $catalog = $context->get(\App\Plugins\AnimeEmotesPlugin\Services\EmoteCatalogService::class);
            return new \App\Plugins\AnimeEmotesPlugin\Services\EmoteParser($catalog);
        });

        $context->singleton(\App\Plugins\AnimeEmotesPlugin\Services\EmoteUploader::class, function () {
            return new \App\Plugins\AnimeEmotesPlugin\Services\EmoteUploader();
        });

        $context->singleton(\App\Plugins\AnimeEmotesPlugin\Controllers\AdminAnimeEmotesController::class, function () use ($context) {
            return new \App\Plugins\AnimeEmotesPlugin\Controllers\AdminAnimeEmotesController(
                $context->get(\App\Plugins\AnimeEmotesPlugin\Domain\AnimeEmoteRepositoryInterface::class),
                $context->get(\App\Plugins\AnimeEmotesPlugin\Services\EmoteCatalogService::class),
                $context->get(\App\Plugins\AnimeEmotesPlugin\Services\EmoteUploader::class),
                $context->has(\App\View\TemplateEngine::class) ? $context->get(\App\View\TemplateEngine::class) : null
            );
        });

        $context->singleton(\App\Plugins\AnimeEmotesPlugin\Controllers\AnimeEmotesApiController::class, function () use ($context) {
            return new \App\Plugins\AnimeEmotesPlugin\Controllers\AnimeEmotesApiController($context->get(\App\Plugins\AnimeEmotesPlugin\Services\EmoteCatalogService::class));
        });
    }

    public function boot(RuntimeContext $context): void
    {
        AnimeEmotesPlugin::setAttached(true);
        foreach ($this->menuItems() as $item) {
            AdminNavigationRegistry::getDefaultInstance()->register($item);
        }

        $hookEngine = \App\View\Theme\ThemeHookEngine::getInstance();
        $buttonCallback = function (mixed ...$args): string {
            if (!AnimeEmotesPlugin::isAttached()) {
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
            return trim(\App\Core\FileLoader::capture('plugin.anime_emotes.partials/picker_button', [
                'targetInputId' => $targetInputId,
                'title' => $title,
                'label' => $label,
                'showLabel' => $showLabel,
            ]));
        };

        $hookEngine->addHook('threads_editor_toolbar', $buttonCallback, 10, 'anime_emotes');
        $hookEngine->addHook('reply_editor_toolbar', $buttonCallback, 10, 'anime_emotes');
        $hookEngine->addHook('blog_comment_toolbar', $buttonCallback, 10, 'anime_emotes');

        $hookEngine->addHook('anime_emotes_head', function (): string {
            if (!AnimeEmotesPlugin::isAttached()) {
                return '';
            }
            return \App\Core\FileLoader::capture('plugin.anime_emotes.partials/head_assets');
        }, 10, 'anime_emotes');

        $parser = $context->has(\App\Plugins\AnimeEmotesPlugin\Services\EmoteParser::class) ? $context->get(\App\Plugins\AnimeEmotesPlugin\Services\EmoteParser::class) : null;
        if ($parser !== null) {
            \App\Events\Hook::addFilter('post.content.filter', function (string $content, array $ctx = []) use ($parser): string {
                if (!AnimeEmotesPlugin::isAttached()) {
                    return $content;
                }
                $tenantId = (string)($ctx['tenant_id'] ?? 'default');
                return $parser->parse($content, $tenantId);
            }, 10, 'anime_emotes');

            \App\Events\Hook::addFilter('blog.comment.content.filter', function (string $content, array $ctx = []) use ($parser): string {
                if (!AnimeEmotesPlugin::isAttached()) {
                    return $content;
                }
                $tenantId = (string)($ctx['tenant_id'] ?? 'default');
                return $parser->parse($content, $tenantId);
            }, 10, 'anime_emotes');
        }
    }

    public function detach(RuntimeContext $context): void
    {
        AnimeEmotesPlugin::setAttached(false);
        \App\View\Theme\ThemeHookEngine::getInstance()->removeByOwner('anime_emotes');
        \App\Events\Hook::removeHooksByOwner('anime_emotes');
        AdminNavigationRegistry::getDefaultInstance()->removeByExtension('anime_emotes');
    }

    public function routes(): array
    {
        return array_merge(
            RouteFileLoader::load(Path::plugin('AnimeEmotesPlugin', 'Infrastructure/Http/Routes/web.php'), RouteScope::WEB, 'anime_emotes'),
            RouteFileLoader::load(Path::plugin('AnimeEmotesPlugin', 'Infrastructure/Http/Routes/api.php'), RouteScope::API, 'anime_emotes')
        );
    }

    public function translations(): array
    {
        return \App\Core\I18n\TranslationSourceRegistry::discoverDirectorySources(
            'anime_emotes',
            \App\Core\Path::plugin('AnimeEmotesPlugin', 'Resources/lang')
        );
    }

    public function middlewares(): array
    {
        return [];
    }

    public function views(): array
    {
        $viewDir = Path::plugin('AnimeEmotesPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [
                new ViewSource('anime_emotes', 'plugin.anime_emotes', $viewDir, [
                    'admin/index',
                    'admin/form',
                    'admin/categories',
                    'partials/picker_modal',
                    'partials/picker_button',
                    'partials/head_assets',
                ]),
            ];
        }

        return [];
    }
}
