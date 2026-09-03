<?php

declare(strict_types=1);

namespace App\Plugins\SecurityEnhancementsPlugin;

use App\Core\Container;
use App\Plugins\PluginInterface;
use App\Application\Contracts\LoginSecurityInterface;
use App\Database\Connection;
use App\Plugins\SecurityEnhancementsPlugin\Controllers\SecuritySessionController;
use App\Plugins\SecurityEnhancementsPlugin\Services\LoginSecurityService;

final class SecurityEnhancementsPlugin implements PluginInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.security_enhancements.name');
    }

    public function getSlug(): string
    {
        return 'security_enhancements';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.security_enhancements.author');
    }

    public function getDescription(): string
    {
        return __('plugins.security_enhancements.description');
    }

    public function register(Container $container): void
    {
        $container->singleton(LoginSecurityInterface::class, fn() => new LoginSecurityService($container->get(Connection::class)));
        $container->singleton(SecuritySessionController::class, fn() => new SecuritySessionController($container->get(LoginSecurityInterface::class)));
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
