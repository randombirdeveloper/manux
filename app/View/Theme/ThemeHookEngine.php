<?php

declare(strict_types=1);

namespace App\View\Theme;

class ThemeHookEngine
{
    private static ?ThemeHookEngine $instance = null;
    private array $hooks = [];

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function addHook(string $hookName, callable $callback, int $priority = 10): void
    {
        $this->hooks[$hookName][$priority][] = $callback;
    }

    public function renderHook(string $hookName, array $args = []): string
    {
        if (!isset($this->hooks[$hookName])) {
            return '';
        }

        ksort($this->hooks[$hookName]);
        $output = '';

        foreach ($this->hooks[$hookName] as $callbacks) {
            foreach ($callbacks as $callback) {
                $output .= (string)call_user_func_array($callback, $args);
            }
        }

        return $output;
    }

    public function clear(): void
    {
        $this->hooks = [];
    }
}

