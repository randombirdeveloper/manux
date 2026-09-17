<?php

declare(strict_types=1);

namespace App\Adapters;

use App\Core\Container;
use App\Plugins\PluginInterface;
use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;

final class LegacyPluginAdapterProvider implements ExtensionProviderInterface
{
    private PluginInterface $plugin;

    public function __construct(PluginInterface $plugin)
    {
        $this->plugin = $plugin;
    }

    public function getPlugin(): PluginInterface
    {
        return $this->plugin;
    }

    public function register(RegistrationContext $context): void
    {
        $container = Container::getInstance() ?? new Container();
        $this->plugin->register($container);
    }

    public function boot(RuntimeContext $context): void
    {
        $container = Container::getInstance() ?? new Container();
        $this->plugin->boot($container);
    }
}
