<?php

declare(strict_types=1);

namespace App\Plugins\SocialMediaPlugin;

use App\Core\Container;
use App\Events\Hook;
use App\Http\Controllers\Admin\AdminSocialController;
use App\Http\Router;
use App\Plugins\PluginInterface;
use App\View\ShortcodeEngine;
use App\View\Theme\ThemeHookEngine;
use App\View\WidgetRegion;

class SocialMediaPlugin implements PluginInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.social_media.name');
    }

    public function getSlug(): string
    {
        return 'social_media';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.social_media.author');
    }

    public function getDescription(): string
    {
        return __('plugins.social_media.description');
    }

    public function register(Container $container): void
    {
        $container->singleton(AdminSocialController::class, function (Container $c) {
            $settingsManager = $c->get(\App\Settings\SettingsSchemaManager::class);
            $translator = $c->get(\App\I18n\Translator::class);
            $responder = $c->get(\App\Http\Responders\AdminResponder::class);

            return new AdminSocialController(
                new \App\Application\Admin\Social\SocialLinkService($settingsManager),
                $responder,
                $translator
            );
        });
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        ThemeHookEngine::getInstance()->addHook('footer_social', function (): string {
            return self::render();
        });

        ThemeHookEngine::getInstance()->addHook('header_social', function (): string {
            return self::render('header');
        });

        Hook::addAction('theme_footer_social', function (): void {
            echo self::render();
        });

        WidgetRegion::registerWidget('footer', function (): string {
            return self::render();
        });

        WidgetRegion::registerWidget('footer_social', function (): string {
            return self::render();
        });

        ShortcodeEngine::register('social_links', function (array $params = []): string {
            $variant = (string)($params['variant'] ?? 'default');
            return self::render($variant);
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

        $router->get('/admin/social', [AdminSocialController::class, 'index']);
        $router->get('/admin/social/add', [AdminSocialController::class, 'add']);
        $router->post('/admin/social', [AdminSocialController::class, 'store']);
        $router->get('/admin/social/edit/{id}', [AdminSocialController::class, 'edit']);
        $router->post('/admin/social/update/{id}', [AdminSocialController::class, 'update']);
        $router->post('/admin/social/delete/{id}', [AdminSocialController::class, 'destroy']);
        $router->post('/admin/social/bulk', [AdminSocialController::class, 'bulkAction']);
        $router->post('/admin/social/reorder', [AdminSocialController::class, 'reorder']);
    }

    public function detach(): void
    {
        self::$attached = false;
    }

    public static function isAttached(): bool
    {
        return self::$attached;
    }

    public static function render(string $variant = 'footer'): string
    {
        if (!self::$attached) {
            return '';
        }

        $links = function_exists('social_links') ? social_links() : [];
        if (empty($links)) {
            return '';
        }

        $html = '<div class="social-links-container flex items-center justify-center gap-2.5 my-3 flex-wrap" data-social-variant="' . htmlspecialchars($variant, ENT_QUOTES, 'UTF-8') . '">';

        foreach ($links as $link) {
            $url = htmlspecialchars((string)($link['url'] ?? ''), ENT_QUOTES, 'UTF-8');
            $label = htmlspecialchars((string)($link['label'] ?? ''), ENT_QUOTES, 'UTF-8');
            $icon = htmlspecialchars((string)($link['icon'] ?? 'fa-solid fa-globe'), ENT_QUOTES, 'UTF-8');
            $platform = htmlspecialchars((string)($link['platform'] ?? ''), ENT_QUOTES, 'UTF-8');
            $color = htmlspecialchars((string)($link['color'] ?? '#6366F1'), ENT_QUOTES, 'UTF-8');

            $html .= '<a href="' . $url . '" target="_blank" rel="noopener noreferrer" title="' . $label . '" aria-label="' . $label . '" data-platform="' . $platform . '" data-color="' . $color . '" class="social-link-btn inline-flex items-center justify-center w-9 h-9 rounded-xl bg-dark-surface/80 hover:bg-brand-600 text-dark-muted hover:text-white border border-dark-border/60 hover:border-brand-500 transition-all duration-200 shadow-sm no-underline group">';
            $html .= '<i class="' . $icon . ' text-sm group-hover:scale-110 transition-transform"></i>';
            $html .= '</a>';
        }

        $html .= '</div>';
        return $html;
    }

    public function getMigrations(): array
    {
        return [];
    }
}
