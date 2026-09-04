<?php

declare(strict_types=1);

namespace App\Core\View;

use App\Exceptions\NotFoundException;

final class PluginViewUnavailableException extends NotFoundException
{
    public function __construct(string $view, ?string $pluginId = null)
    {
        $msg = $pluginId !== null
            ? "Plugin view '{$view}' for plugin '{$pluginId}' is currently unavailable."
            : "Plugin view '{$view}' is currently unavailable.";

        parent::__construct($msg);
    }
}
