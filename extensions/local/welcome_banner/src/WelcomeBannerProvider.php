<?php

declare(strict_types=1);

namespace Extensions\Local\WelcomeBanner;

use App\View\ShortcodeEngine;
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

        $viewFile = __DIR__ . '/../resources/views/banner.php';
        if (file_exists($viewFile)) {
            $viewData = ['title' => $renderedTitle, 'message' => $renderedMessage];
            extract($viewData);
            ob_start();
            include $viewFile;
            return (string)ob_get_clean();
        }

        return '<div class="welcome-banner"><h3>' . htmlspecialchars((string)$renderedTitle, ENT_QUOTES, 'UTF-8') . '</h3><p>' . htmlspecialchars((string)$renderedMessage, ENT_QUOTES, 'UTF-8') . '</p></div>';
    }
}
