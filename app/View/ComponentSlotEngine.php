<?php

declare(strict_types=1);

namespace App\View;

use App\Core\SingletonTrait;

final class ComponentSlotEngine
{
    use SingletonTrait;

    public function registerSlot(string $slotName, string|callable $componentOrCallback, int $priority = 10, array $props = []): void
    {
        SlotRegistry::register($slotName, $componentOrCallback, $priority, $props);
    }

    public function renderSlot(string $slotName, array $context = []): string
    {
        return SlotRegistry::render($slotName, $context);
    }

    public function hasSlot(string $slotName): bool
    {
        return SlotRegistry::hasSlot($slotName);
    }

    public function clear(): void
    {
        SlotRegistry::clear();
    }
}
