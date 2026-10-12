<?php

declare(strict_types=1);

namespace App\Plugins\ContentShieldPlugin;

use App\Core\Container;
use App\Events\Hook;
use App\Http\Router;
use App\Plugins\ConfigurablePluginInterface;
use App\Plugins\ContentShieldPlugin\Controllers\AdminContentShieldController;
use App\Plugins\ContentShieldPlugin\Controllers\ContentShieldApiController;
use App\Plugins\ContentShieldPlugin\Domain\ShieldIncident;
use App\Plugins\ContentShieldPlugin\Domain\ShieldRepositoryInterface;
use App\Plugins\ContentShieldPlugin\Infrastructure\Migrations\CreateContentShieldTables;
use App\Plugins\ContentShieldPlugin\Infrastructure\Persistence\PdoShieldRepository;
use App\Plugins\ContentShieldPlugin\Services\CardRenderer;
use App\Plugins\ContentShieldPlugin\Services\ContentNormalizer;
use App\Plugins\ContentShieldPlugin\Services\ProfanityDetector;
use App\Plugins\ContentShieldPlugin\Services\WhitelistManager;
use App\Plugins\PluginInterface;
use App\View\TemplateEngine;
use App\View\Theme\ThemeHookEngine;

final class ContentShieldPlugin implements PluginInterface, ConfigurablePluginInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return (string)__('plugins.content_shield.name');
    }

    public function getSlug(): string
    {
        return 'content_shield';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return (string)__('plugins.content_shield.author');
    }

    public function getDescription(): string
    {
        return (string)__('plugins.content_shield.description');
    }

    public function register(Container $container): void
    {
        $container->singleton(ShieldRepositoryInterface::class, function () use ($container) {
            $conn = $container->has(\App\Database\Connection::class) ? $container->get(\App\Database\Connection::class) : null;
            return new PdoShieldRepository($conn);
        });

        $container->singleton(ContentNormalizer::class, function () {
            return new ContentNormalizer();
        });

        $container->singleton(WhitelistManager::class, function () use ($container) {
            return new WhitelistManager($container->get(ShieldRepositoryInterface::class));
        });

        $container->singleton(ProfanityDetector::class, function () use ($container) {
            return new ProfanityDetector(
                $container->get(ShieldRepositoryInterface::class),
                $container->get(ContentNormalizer::class),
                $container->get(WhitelistManager::class)
            );
        });

        $container->singleton(CardRenderer::class, function () {
            return new CardRenderer();
        });

        $container->singleton(AdminContentShieldController::class, function () use ($container) {
            return new AdminContentShieldController(
                $container->get(ShieldRepositoryInterface::class),
                $container->has(TemplateEngine::class) ? $container->get(TemplateEngine::class) : null
            );
        });

        $container->singleton(ContentShieldApiController::class, function () use ($container) {
            return new ContentShieldApiController(
                $container->get(ProfanityDetector::class),
                $container->get(ContentNormalizer::class),
                $container->get(CardRenderer::class),
                $container->get(ShieldRepositoryInterface::class)
            );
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

        $router->get('/admin/content-shield', [AdminContentShieldController::class, 'index'], [], 'admin.content_shield.index');
        $router->get('/admin/content-shield/rules', [AdminContentShieldController::class, 'rules'], [], 'admin.content_shield.rules');
        $router->post('/admin/content-shield/rules/store', [AdminContentShieldController::class, 'storeRule'], [], 'admin.content_shield.rules.store');
        $router->delete('/admin/content-shield/rules/delete/{id}', [AdminContentShieldController::class, 'destroyRule'], [], 'admin.content_shield.rules.delete');

        $router->get('/admin/content-shield/whitelist', [AdminContentShieldController::class, 'whitelist'], [], 'admin.content_shield.whitelist');
        $router->post('/admin/content-shield/whitelist/store', [AdminContentShieldController::class, 'storeWhitelist'], [], 'admin.content_shield.whitelist.store');
        $router->delete('/admin/content-shield/whitelist/delete/{id}', [AdminContentShieldController::class, 'destroyWhitelist'], [], 'admin.content_shield.whitelist.delete');

        $router->get('/admin/content-shield/sandbox', [AdminContentShieldController::class, 'sandbox'], [], 'admin.content_shield.sandbox');
        $router->post('/admin/content-shield/incidents/confirm/{id}', [AdminContentShieldController::class, 'confirmIncident'], [], 'admin.content_shield.incidents.confirm');
        $router->post('/admin/content-shield/incidents/dismiss/{id}', [AdminContentShieldController::class, 'dismissIncident'], [], 'admin.content_shield.incidents.dismiss');

        $router->post('/api/v1/content-shield/analyze', [ContentShieldApiController::class, 'analyze'], [], 'api.v1.content_shield.analyze');
        $router->post('/api/v1/content-shield/incidents/{id}/action', [ContentShieldApiController::class, 'actionIncident'], [], 'api.v1.content_shield.incidents.action');
    }

    private function registerHooksAndFilters(Container $container): void
    {
        ThemeHookEngine::getInstance()->addHook('content_shield_head', function (): string {
            if (!self::$attached) {
                return '';
            }
            return '<link rel="stylesheet" href="/assets/plugins/content-shield/css/content-shield.css">' . "\n" .
                   '<script defer src="/assets/plugins/content-shield/js/content-shield.js"></script>' . "\n";
        });

        $detector = $container->has(ProfanityDetector::class) ? $container->get(ProfanityDetector::class) : null;
        $renderer = $container->has(CardRenderer::class) ? $container->get(CardRenderer::class) : null;
        $repository = $container->has(ShieldRepositoryInterface::class) ? $container->get(ShieldRepositoryInterface::class) : null;

        if ($detector !== null && $renderer !== null) {
            Hook::addFilter('post.content.filter', function (string $content, array $context = []) use ($detector, $renderer, $repository): string {
                if (!self::$attached) {
                    return $content;
                }
                $tenantId = (string)($context['tenant_id'] ?? 'default');
                $postId = (int)($context['post_id'] ?? 0);
                $userId = isset($context['user_id']) ? (int)$context['user_id'] : null;

                $scanResult = $detector->scan($content, $tenantId);
                if (!$scanResult->detected) {
                    return $content;
                }

                if ($repository !== null && $postId > 0) {
                    try {
                        $matchedRule = !empty($scanResult->matches[0]['rule']) ? $scanResult->matches[0]['rule'] : null;
                        $incident = new ShieldIncident(
                            tenantId: $tenantId,
                            contentType: 'post',
                            contentId: $postId,
                            userId: $userId,
                            matchedRuleId: $matchedRule ? $matchedRule->id : null,
                            matchedWord: implode(', ', $scanResult->matchedWords),
                            originalSnippet: mb_substr(strip_tags($content), 0, 200, 'UTF-8'),
                            actionTaken: $scanResult->suggestedAction,
                            status: 'flagged'
                        );
                        $repository->saveIncident($incident);
                    } catch (\Throwable $e) {
                        error_log($e->getMessage());
                    }
                }

                return $renderer->render($content, $scanResult, 'post-' . $postId);
            }, 20, 'content_shield');

            Hook::addFilter('blog.comment.content.filter', function (string $content, array $context = []) use ($detector, $renderer): string {
                if (!self::$attached) {
                    return $content;
                }
                $tenantId = (string)($context['tenant_id'] ?? 'default');
                $commentId = (int)($context['comment_id'] ?? 0);

                $scanResult = $detector->scan($content, $tenantId);
                if (!$scanResult->detected) {
                    return $content;
                }

                return $renderer->render($content, $scanResult, 'comment-' . $commentId);
            }, 20, 'content_shield');
        }
    }

    public function detach(): void
    {
        self::$attached = false;
        Hook::removeHooksByOwner('content_shield');
    }

    public static function isAttached(): bool
    {
        return self::$attached;
    }

    public function getMigrations(): array
    {
        return [
            CreateContentShieldTables::class,
        ];
    }

    public function getConfigSchema(): array
    {
        return [
            'default_action' => [
                'type' => 'select',
                'label' => 'content_shield.config_default_action',
                'options' => ['warning_card', 'blur_mask', 'auto_flag'],
                'default' => 'warning_card',
            ],
            'auto_blur_threshold' => [
                'type' => 'number',
                'label' => 'content_shield.config_blur_threshold',
                'default' => 40,
            ],
        ];
    }

    public function getSettings(): array
    {
        return [];
    }

    public function updateSettings(array $settings): void
    {
    }

    public function getSettingsRouteName(): string
    {
        return 'admin.content_shield.index';
    }
}
