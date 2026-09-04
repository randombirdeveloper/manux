<?php

declare(strict_types=1);

namespace App\Plugins;

interface ConfigurablePluginInterface
{
    public function getSettingsRouteName(): string;
}
