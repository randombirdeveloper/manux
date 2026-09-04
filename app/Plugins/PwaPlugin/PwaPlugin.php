<?php

declare(strict_types=1);

namespace App\Plugins\PwaPlugin;

use App\Core\Container;
use App\Plugins\PluginInterface;

final class PwaPlugin implements PluginInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.pwa.name');
    }

    public function getSlug(): string
    {
        return 'pwa';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.pwa.author');
    }

    public function getDescription(): string
    {
        return __('plugins.pwa.description');
    }

    public function register(Container $container): void
    {
    }

    public function boot(Container $container): void
    {
        self::$attached = true;
        $registry = \App\Core\View\ViewRegistry::getDefaultInstance();
        $registry->registerSlot(new \App\Core\View\ViewSlotContribution('head', 'pwa', static function (): string {
            $fragment = __DIR__ . '/Resources/views/fragments/head.php';
            if (file_exists($fragment)) {
                ob_start();
                require $fragment;
                return (string)ob_get_clean();
            }
            return '';
        }));
        $registry->registerSlot(new \App\Core\View\ViewSlotContribution('scripts', 'pwa', static function (): string {
            $fragment = __DIR__ . '/Resources/views/fragments/scripts.php';
            if (file_exists($fragment)) {
                ob_start();
                require $fragment;
                return (string)ob_get_clean();
            }
            return '';
        }));
    }

    public function detach(): void
    {
        self::$attached = false;
        \App\Core\View\ViewRegistry::getDefaultInstance()->unregisterPlugin('pwa');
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
