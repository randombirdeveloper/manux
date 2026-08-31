<?php

declare(strict_types=1);

namespace App\Plugins\AnnouncementPlugin;

use App\Core\Container;
use App\Http\Router;
use App\Plugins\PluginInterface;
use App\View\Theme\ThemeHookEngine;

class AnnouncementPlugin implements PluginInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.announcement.name');
    }

    public function getSlug(): string
    {
        return 'announcement';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.announcement.author');
    }

    public function getDescription(): string
    {
        return __('plugins.announcement.description');
    }

    public function register(Container $container): void
    {
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        ThemeHookEngine::getInstance()->addHook('site_announcement_banner', function (mixed $message = null, string $type = 'info'): string {
            if (!self::$attached || empty($message)) {
                return '';
            }

            $safeMsg = htmlspecialchars((string)$message, ENT_QUOTES, 'UTF-8');
            $safeType = htmlspecialchars($type, ENT_QUOTES, 'UTF-8');

            return "<div class=\"announcement-banner p-4 mb-6 rounded-2xl bg-brand-500/10 border border-brand-500/30 text-white flex items-center justify-between shadow-sm\" data-banner-type=\"{$safeType}\">
                <div class=\"flex items-center gap-3\">
                    <i class=\"fa-solid fa-bullhorn text-brand-400\"></i>
                    <span class=\"text-sm font-medium\">{$safeMsg}</span>
                </div>
            </div>";
        });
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
