<?php

declare(strict_types=1);

namespace App\Events;

class UiHookRenderer
{
    private HookBusInterface $hookBus;

    public function __construct(?HookBusInterface $hookBus = null)
    {
        $this->hookBus = $hookBus ?? (function_exists('app') && app()->has(HookBusInterface::class) ? app(HookBusInterface::class) : new HookBus());
    }

    public function render(string $hookName, mixed ...$args): string
    {
        $obLevel = ob_get_level();
        ob_start();
        try {
            $this->hookBus->doAction('ui.' . $hookName, ...$args);
            $content = ob_get_clean();
        } catch (\Throwable $e) {
            \App\Core\Isolation\PluginExecutionSandbox::restoreOutputBuffers($obLevel);
            $content = '';
        }

        $filteredContent = $this->hookBus->applyFilters('ui.filter.' . $hookName, is_string($content) ? $content : '', ...$args);
        return is_string($filteredContent) ? $filteredContent : '';
    }
}
