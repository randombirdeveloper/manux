<?php

declare(strict_types=1);

namespace App\Plugins\SecurityEnhancementsPlugin;

use App\Application\Contracts\LoginSecurityInterface;
use App\Core\Container;
use App\Modules\IdentityAccess\Domain\Repository\LoginSecurityRepositoryInterface;
use App\Modules\IdentityAccess\Infrastructure\Persistence\DatabaseLoginSecurityRepository;
use App\Plugins\SecurityEnhancementsPlugin\Controllers\SecuritySessionController;
use App\Plugins\SecurityEnhancementsPlugin\Services\LoginSecurityService;

final class SecurityEnhancementsPlugin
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
        (new SecurityEnhancementsPluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        self::$attached = true;
        (new SecurityEnhancementsPluginServiceProvider())->boot($container);
    }

    public static function setAttached(bool $attached): void
    {
        self::$attached = $attached;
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
