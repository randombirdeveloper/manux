<?php

declare(strict_types=1);

namespace App\Plugins\ContentShieldPlugin;

use App\Core\Container;
use App\Events\Hook;
use App\Http\Router;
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
use App\View\TemplateEngine;
use App\View\Theme\ThemeHookEngine;

final class ContentShieldPlugin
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
        (new ContentShieldPluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        if ($container->has(Router::class)) {
            $this->registerRoutes($container->get(Router::class));
        }

        (new ContentShieldPluginServiceProvider())->boot($container);
    }

    public function registerRoutes(Router $router): void
    {
        if (!self::$attached) {
            return;
        }

        $adminMw = [\App\Http\Middlewares\AdminAuthMiddleware::class];
        $router->get('/admin/content-shield', [AdminContentShieldController::class, 'index'], $adminMw, 'admin.content_shield.index');
        $router->get('/admin/content-shield/rules', [AdminContentShieldController::class, 'rules'], $adminMw, 'admin.content_shield.rules');
        $router->post('/admin/content-shield/rules/store', [AdminContentShieldController::class, 'storeRule'], $adminMw, 'admin.content_shield.rules.store');
        $router->delete('/admin/content-shield/rules/delete/{id}', [AdminContentShieldController::class, 'destroyRule'], $adminMw, 'admin.content_shield.rules.delete');

        $router->get('/admin/content-shield/whitelist', [AdminContentShieldController::class, 'whitelist'], $adminMw, 'admin.content_shield.whitelist');
        $router->post('/admin/content-shield/whitelist/store', [AdminContentShieldController::class, 'storeWhitelist'], $adminMw, 'admin.content_shield.whitelist.store');
        $router->delete('/admin/content-shield/whitelist/delete/{id}', [AdminContentShieldController::class, 'destroyWhitelist'], $adminMw, 'admin.content_shield.whitelist.delete');

        $router->get('/admin/content-shield/sandbox', [AdminContentShieldController::class, 'sandbox'], $adminMw, 'admin.content_shield.sandbox');
        $router->post('/admin/content-shield/incidents/confirm/{id}', [AdminContentShieldController::class, 'confirmIncident'], $adminMw, 'admin.content_shield.incidents.confirm');
        $router->post('/admin/content-shield/incidents/dismiss/{id}', [AdminContentShieldController::class, 'dismissIncident'], $adminMw, 'admin.content_shield.incidents.dismiss');

        $router->post('/api/v1/content-shield/analyze', [ContentShieldApiController::class, 'analyze'], [], 'api.v1.content_shield.analyze');
        $router->post('/api/v1/content-shield/incidents/{id}/action', [ContentShieldApiController::class, 'actionIncident'], [], 'api.v1.content_shield.incidents.action');
    }

    public static function setAttached(bool $attached): void
    {
        self::$attached = $attached;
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
        return (new ContentShieldPluginServiceProvider())->migrations();
    }

    public function getConfigSchema(): array
    {
        return (new ContentShieldPluginServiceProvider())->getConfigSchema();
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
