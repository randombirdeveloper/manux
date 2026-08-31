<?php

declare(strict_types=1);

namespace App\Plugins\MailTesterPlugin;

use App\Core\Container;
use App\Http\Router;
use App\Plugins\PluginInterface;

class MailTesterPlugin implements PluginInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.mail_tester.name');
    }

    public function getSlug(): string
    {
        return 'mail-tester';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.mail_tester.author');
    }

    public function getDescription(): string
    {
        return __('plugins.mail_tester.description');
    }

    public function register(Container $container): void
    {
    }

    public function boot(Container $container): void
    {
        self::$attached = true;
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
