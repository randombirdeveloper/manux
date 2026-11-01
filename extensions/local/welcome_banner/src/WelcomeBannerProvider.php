<?php

declare(strict_types=1);

namespace Extensions\Local\WelcomeBanner;

use App\Core\Container;
use App\View\ShortcodeEngine;
use App\View\TemplateEngine;
use App\View\Theme\ThemeHookEngine;
use Framework\Contracts\Extension\AbstractExtensionProvider;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;

final class WelcomeBannerProvider extends AbstractExtensionProvider
{
    public function register(RegistrationContext $context): void
    {
    }

    public function boot(RuntimeContext $context): void
    {
        if (class_exists(ThemeHookEngine::class)) {
            ThemeHookEngine::getInstance()->addHook('forum_header_after', function (): string {
                return self::renderBanner();
            });
        }

        if (class_exists(ShortcodeEngine::class)) {
            ShortcodeEngine::register('welcome_banner', function (array $params): string {
                return self::renderBanner($params['title'] ?? null, $params['message'] ?? null);
            });
        }
    }

    public static function renderBanner(?string $title = null, ?string $message = null): string
    {
        $renderedTitle = $title ?? (function_exists('__') ? __('welcome_banner.title') : 'Welcome');
        $renderedMessage = $message ?? (function_exists('__') ? __('welcome_banner.message') : 'Welcome to the forum community');
        $viewData = ['title' => $renderedTitle, 'message' => $renderedMessage];

        $viewFile = __DIR__ . '/../resources/views/banner.twig';
        if (is_file($viewFile)) {
            $container = Container::getInstance();
            $engine = $container->has(TemplateEngine::class)
                ? $container->get(TemplateEngine::class)
                : new TemplateEngine();
            return $engine->getTwig()->renderFile($viewFile, $viewData, [dirname($viewFile)]);
        }

        return '';
    }
}
