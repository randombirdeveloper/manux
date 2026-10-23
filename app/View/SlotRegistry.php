<?php

declare(strict_types=1);

namespace App\View;

use App\Core\Container;
use App\View\Components\ComponentInterface;

final class SlotRegistry
{
    private static array $slots = [];
    private static array $sortedSlots = [];

    public static function register(string $slotName, string|callable $componentOrCallback, int $priority = 10, array $props = [], ?string $ownerId = null): void
    {
        if ($ownerId !== null && isset(self::$slots[$slotName][$priority])) {
            foreach (self::$slots[$slotName][$priority] as $existing) {
                if (($existing['owner'] ?? null) === $ownerId && $existing['handler'] === $componentOrCallback) {
                    return;
                }
            }
        }

        self::$slots[$slotName][$priority][] = [
            'handler' => $componentOrCallback,
            'props' => $props,
            'owner' => $ownerId,
        ];
        unset(self::$sortedSlots[$slotName]);
    }

    public static function registerTemplate(string $slotName, string $templateId, int $priority = 10, array $props = [], ?string $ownerId = null): void
    {
        self::$slots[$slotName][$priority][] = [
            'template' => $templateId,
            'props' => $props,
            'owner' => $ownerId,
        ];
        unset(self::$sortedSlots[$slotName]);
    }

    public static function unregister(string $slotName): void
    {
        unset(self::$slots[$slotName]);
        unset(self::$sortedSlots[$slotName]);
    }

    public static function unregisterOwner(string $ownerId): void
    {
        foreach (self::$slots as $slotName => $priorities) {
            foreach ($priorities as $priority => $items) {
                self::$slots[$slotName][$priority] = array_values(array_filter(
                    $items,
                    static fn (array $item): bool => ($item['owner'] ?? null) !== $ownerId
                ));
                if (empty(self::$slots[$slotName][$priority])) {
                    unset(self::$slots[$slotName][$priority]);
                }
            }
            if (empty(self::$slots[$slotName])) {
                unset(self::$slots[$slotName]);
            }
        }
        self::$sortedSlots = [];
    }

    public static function render(string $slotName, array $context = []): string
    {
        return self::renderFiltered($slotName, $context, []);
    }

    public static function renderFiltered(string $slotName, array $context = [], array $excluded = []): string
    {
        if (!isset(self::$slots[$slotName])) {
            return '';
        }

        if (!isset(self::$sortedSlots[$slotName])) {
            $sorted = self::$slots[$slotName];
            ksort($sorted);
            self::$sortedSlots[$slotName] = $sorted;
        }

        $sortedGroups = self::$sortedSlots[$slotName];

        $html = '';
        foreach ($sortedGroups as $group) {
            foreach ($group as $item) {
                $handler = $item['handler'] ?? null;
                $owner = $item['owner'] ?? null;

                if ($owner !== null && function_exists('extension_active')) {
                    $container = Container::getInstance();
                    $hasRuntime = $container !== null && (
                        $container->has(\Framework\Contracts\Extension\ExtensionFeatureAvailabilityInterface::class)
                        || $container->has(\Framework\Contracts\Extension\ExtensionRuntimeInterface::class)
                        || $container->has(\Framework\Contracts\Extension\CompiledRuntimeSnapshot::class)
                    );
                    if ($hasRuntime && !extension_active($owner)) {
                        continue;
                    }
                }

                if ($owner !== null && in_array($owner, $excluded, true)) {
                    continue;
                }
                if (is_string($handler) && in_array($handler, $excluded, true)) {
                    continue;
                }

                $props = array_merge($item['props'], $context);
                $ownerString = is_string($owner) ? $owner : null;

                $html .= \App\Core\Isolation\PluginExecutionSandbox::executeSlot(
                    $ownerString,
                    $slotName,
                    static function () use ($item, $handler, $props): string {
                        if (isset($item['template']) && is_string($item['template'])) {
                            $container = Container::getInstance();
                            $engine = $container !== null && $container->has(TemplateEngine::class)
                                ? $container->get(TemplateEngine::class)
                                : new TemplateEngine();
                            return $engine->render($item['template'], $props, null);
                        }

                        if (is_string($handler) && class_exists($handler)) {
                            $instance = Container::getInstance()->has($handler)
                                ? Container::getInstance()->get($handler)
                                : new $handler();

                            if ($instance instanceof ComponentInterface) {
                                return $instance->render($props);
                            }
                            if (is_object($instance) && is_callable([$instance, 'render'])) {
                                return (string)$instance->render($props);
                            }
                            if (is_callable($instance)) {
                                return (string)$instance($props);
                            }
                        } elseif (is_callable($handler)) {
                            return (string)call_user_func($handler, $props);
                        }

                        return '';
                    }
                );
            }
        }

        return $html;
    }

    public static function getSlots(): array
    {
        return self::$slots;
    }

    public static function hasSlot(string $slotName): bool
    {
        return !empty(self::$slots[$slotName]);
    }

    public static function clear(): void
    {
        self::$slots = [];
        self::$sortedSlots = [];
    }
}
