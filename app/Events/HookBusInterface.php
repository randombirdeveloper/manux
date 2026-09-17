<?php

declare(strict_types=1);

namespace App\Events;

interface HookBusInterface
{
    public function addAction(string $tag, callable $callback, int $priority = 10, ?string $ownerId = null): void;
    public function doAction(string $tag, mixed ...$args): void;
    public function addFilter(string $tag, callable $callback, int $priority = 10, ?string $ownerId = null): void;
    public function applyFilters(string $tag, mixed $value, mixed ...$args): mixed;
    public function removeHooksByOwner(string $ownerId): void;
    public function clearHooks(): void;
}
