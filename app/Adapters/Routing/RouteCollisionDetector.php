<?php

declare(strict_types=1);

namespace App\Adapters\Routing;

use InvalidArgumentException;

final class RouteCollisionDetector
{
    private array $registeredNames = [];
    private array $registeredEndpoints = [];

    public function assertNoCollision(string $owner, ?string $name, string $method, string $path): void
    {
        if ($name !== null && $name !== '') {
            if (isset($this->registeredNames[$name]) && $this->registeredNames[$name] !== $owner) {
                throw new InvalidArgumentException("Route name collision detected: '{$name}' is already registered by '{$this->registeredNames[$name]}'");
            }
            $this->registeredNames[$name] = $owner;
        }

        $endpointKey = strtoupper($method) . ':' . $path;
        if (isset($this->registeredEndpoints[$endpointKey]) && $this->registeredEndpoints[$endpointKey] !== $owner) {
            throw new InvalidArgumentException("Route endpoint collision detected: '{$endpointKey}' is already registered by '{$this->registeredEndpoints[$endpointKey]}'");
        }
        $this->registeredEndpoints[$endpointKey] = $owner;
    }

    public function removeByOwner(string $owner): void
    {
        foreach ($this->registeredNames as $name => $registeredOwner) {
            if ($registeredOwner === $owner) {
                unset($this->registeredNames[$name]);
            }
        }

        foreach ($this->registeredEndpoints as $endpointKey => $registeredOwner) {
            if ($registeredOwner === $owner) {
                unset($this->registeredEndpoints[$endpointKey]);
            }
        }
    }

    public function reset(): void
    {
        $this->registeredNames = [];
        $this->registeredEndpoints = [];
    }
}
