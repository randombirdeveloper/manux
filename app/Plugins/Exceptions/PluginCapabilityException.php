<?php

declare(strict_types=1);

namespace App\Plugins\Exceptions;

use RuntimeException;

final class PluginCapabilityException extends RuntimeException
{
    public static function missing(string $pluginId, string $capability): self
    {
        $message = function_exists('__')
            ? __('plugins.error_capability_missing', ['plugin' => $pluginId, 'capability' => $capability])
            : "Plugin '{$pluginId}' does not have the required '{$capability}' capability.";

        return new self($message);
    }
}
