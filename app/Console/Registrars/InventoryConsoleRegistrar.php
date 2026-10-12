<?php

declare(strict_types=1);

namespace App\Console\Registrars;

use App\Console\CommandRegistry;
use App\Console\Commands\InventoryCodeMetricsCommand;
use App\Console\Commands\InventoryPluginsCommand;
use App\Console\Commands\InventoryRoutesCommand;
use App\Console\Commands\PerformanceBudgetCheckCommand;
use App\Core\Container;
use App\Core\Path;
use App\I18n\Translator;

final class InventoryConsoleRegistrar
{
    public static function register(
        CommandRegistry $registry,
        Container $container,
        ?Translator $translator = null
    ): void {
        $rootDir = Path::base();

        $registry->register('inventory:plugins', fn () => new InventoryPluginsCommand($rootDir, $translator));
        $registry->register('inventory:routes', fn () => new InventoryRoutesCommand($rootDir, $translator));
        $registry->register('inventory:code-metrics', fn () => new InventoryCodeMetricsCommand($rootDir, $translator));
        $registry->register('performance:budget-check', fn () => new PerformanceBudgetCheckCommand($rootDir, $translator));
    }
}
