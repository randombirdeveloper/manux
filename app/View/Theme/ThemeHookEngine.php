<?php

declare(strict_types=1);

namespace App\View\Theme;

use App\Core\SingletonTrait;

final class ThemeHookEngine
{
    use SingletonTrait;

    private array $hooks = [];

    public function addHook(string $hookName, callable $callback, int $priority = 10): void
    {
        $this->hooks[$hookName][$priority][] = $callback;
    }

    public function hasHook(string $hookName): bool
    {
        return !empty($this->hooks[$hookName]);
    }

    public function renderHook(string $hookName, mixed $args = []): string
    {
        if (!isset($this->hooks[$hookName])) {
            return '';
        }

        ksort($this->hooks[$hookName]);
        $output = '';
        $positionalArgs = is_array($args) ? array_values($args) : ($args !== null ? [$args] : []);

        foreach ($this->hooks[$hookName] as $callbacks) {
            foreach ($callbacks as $callback) {
                try {
                    $output .= (string)call_user_func_array($callback, $positionalArgs);
                } catch (\Throwable $e) {
                    error_log(sprintf('ThemeHookEngine error executing hook [%s]: %s', $hookName, $e->getMessage()));
                }
            }
        }

        return $output;
    }

    public function dispatchHook(string $hookName, mixed $args = []): string
    {
        return $this->renderHook($hookName, $args);
    }

    public function clear(): void
    {
        $this->hooks = [];
    }
}
