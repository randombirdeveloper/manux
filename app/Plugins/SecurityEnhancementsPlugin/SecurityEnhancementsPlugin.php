<?php

declare(strict_types=1);

namespace App\Plugins\SecurityEnhancementsPlugin;

use App\Application\Contracts\LoginSecurityInterface;
use App\Core\Container;
use App\Modules\IdentityAccess\Domain\Repository\LoginSecurityRepositoryInterface;
use App\Modules\IdentityAccess\Infrastructure\Persistence\DatabaseLoginSecurityRepository;
use App\Plugins\PluginInterface;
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
        if (!$container->has(LoginSecurityRepositoryInterface::class)) {
            $container->singleton(LoginSecurityRepositoryInterface::class, function () {
                return new DatabaseLoginSecurityRepository();
            });
        }
        $container->singleton(LoginSecurityInterface::class, function () use ($container) {
            return new LoginSecurityService($container->get(LoginSecurityRepositoryInterface::class));
        });
        $container->singleton(SecuritySessionController::class, function () use ($container) {
            return new SecuritySessionController($container->get(LoginSecurityInterface::class));
        });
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
