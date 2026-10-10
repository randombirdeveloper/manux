<?php

declare(strict_types=1);

namespace App\Plugins\ReputationContentConcealPlugin;

use App\Core\Container;
use App\Domain\Enums\UserRole;
use App\Events\Hook;
use App\Http\Router;
use App\Plugins\PluginInterface;
use App\Plugins\ReputationContentConcealPlugin\Controllers\AdminConcealSettingsController;
use App\Plugins\ReputationContentConcealPlugin\Services\ConcealEngine;
use App\View\ShortcodeEngine;

class ReputationContentConcealPlugin implements PluginInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.reputation_conceal.name');
    }

    public function getSlug(): string
    {
        return 'reputation_conceal';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.reputation_conceal.author');
    }

    public function getDescription(): string
    {
        return __('plugins.reputation_conceal.description');
    }

    public function register(Container $container): void
    {
        $container->singleton(ConcealEngine::class, function () {
            return new ConcealEngine();
        });
        $container->singleton(AdminConcealSettingsController::class, function () {
            return new AdminConcealSettingsController();
        });
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        $engine = $container->has(ConcealEngine::class)
            ? $container->get(ConcealEngine::class)
            : new ConcealEngine();

        Hook::addFilter('post.content.filter', function (string $content, array $context = []) use ($engine): string {
            if (!self::$attached) {
                return $content;
            }
            $rep = (int)($context['viewer_reputation'] ?? ($_SESSION['reputation'] ?? 0));
            $roleId = (int)($context['viewer_role_id'] ?? ($_SESSION['role_id'] ?? UserRole::GUEST->value));
            return $engine->filterContent($content, $rep, $roleId);
        });

        ShortcodeEngine::register('hide', function (array $params, string $content) use ($engine): string {
            if (!self::$attached) {
                return $content;
            }
            $rep = (int)($_SESSION['reputation'] ?? 0);
            $roleId = (int)($_SESSION['role_id'] ?? UserRole::GUEST->value);
            $score = (int)($params['score'] ?? ($params['rep'] ?? 50));
            return $engine->filterContent("[hide score={$score}]{$content}[/hide]", $rep, $roleId);
        });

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

        $router->get('/admin/conceal/settings', [AdminConcealSettingsController::class, 'index']);
        $router->post('/admin/conceal/settings', [AdminConcealSettingsController::class, 'update']);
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
