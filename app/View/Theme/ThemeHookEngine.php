<?php

declare(strict_types=1);

namespace App\View\Theme;

use App\Core\SingletonTrait;

final class ThemeHookEngine
{
    use SingletonTrait;

    private array $hooks = [];

    public function addHook(string $hookName, callable $callback, int $priority = 10, ?string $ownerId = null): void
    {
        $this->hooks[$hookName][$priority][] = [
            'callback' => $callback,
            'owner' => $ownerId,
        ];
    }

    public function hasHook(string $hookName): bool
    {
        return !empty($this->hooks[$hookName]);
    }

    public function removeByOwner(string $ownerId): void
    {
        foreach ($this->hooks as $hookName => $priorities) {
            foreach ($priorities as $priority => $entries) {
                $this->hooks[$hookName][$priority] = array_values(array_filter(
                    $entries,
                    static fn (mixed $entry): bool => is_array($entry) ? (($entry['owner'] ?? null) !== $ownerId) : true
                ));
                if (empty($this->hooks[$hookName][$priority])) {
                    unset($this->hooks[$hookName][$priority]);
                }
            }
            if (empty($this->hooks[$hookName])) {
                unset($this->hooks[$hookName]);
            }
        }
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
            foreach ($callbacks as $entry) {
                $owner = is_array($entry) && isset($entry['owner']) && is_string($entry['owner']) ? $entry['owner'] : null;
                $callback = is_array($entry) && isset($entry['callback']) && is_callable($entry['callback']) ? $entry['callback'] : $entry;
                if (!is_callable($callback)) {
                    continue;
                }
                if ($owner !== null && function_exists('extension_active')) {
                    $container = \App\Core\Container::getInstance();
                    $hasRuntime = (
                        $container->has(\Framework\Contracts\Extension\ExtensionFeatureAvailabilityInterface::class)
                        || $container->has(\Framework\Contracts\Extension\ExtensionRuntimeInterface::class)
                        || $container->has(\Framework\Contracts\Extension\CompiledRuntimeSnapshot::class)
                    );
                    if ($hasRuntime && !extension_active($owner)) {
                        continue;
                    }
                }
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
