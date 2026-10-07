<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

use Countable;
use InvalidArgumentException;
use IteratorAggregate;
use Traversable;
use ArrayIterator;

final readonly class ContributionCatalog implements Countable, IteratorAggregate
{
    public function __construct(
        private array $envelopes = [],
        private array $routes = [],
        private array $middlewares = [],
        private array $views = [],
        private array $translations = [],
        private array $assets = [],
        private array $commands = [],
        private array $listeners = [],
        private array $schedules = [],
        private array $permissions = [],
        private array $menus = [],
        private array $slots = [],
        private array $healthChecks = [],
        private array $seo = [],
        private array $sitemaps = [],
        private array $migrations = []
    ) {
    }

    public static function fromArray(array $envelopes): self
    {
        $map = [];
        foreach ($envelopes as $envelope) {
            if (!$envelope instanceof ContributionEnvelope) {
                continue;
            }
            $identity = $envelope->getIdentity();
            if (isset($map[$identity])) {
                throw new InvalidArgumentException("Duplicate contribution detected: {$identity}");
            }
            $map[$identity] = $envelope;
        }

        return new self($map);
    }

    public function with(ContributionEnvelope $envelope): self
    {
        $identity = $envelope->getIdentity();
        if (isset($this->envelopes[$identity])) {
            throw new InvalidArgumentException("Duplicate contribution detected: {$identity}");
        }

        $items = $this->envelopes;
        $items[$identity] = $envelope;

        return new self($items, $this->routes, $this->middlewares, $this->views, $this->translations, $this->assets, $this->commands, $this->listeners, $this->schedules, $this->permissions, $this->menus, $this->slots, $this->healthChecks, $this->seo, $this->sitemaps, $this->migrations);
    }

    public function has(string $identity): bool
    {
        return isset($this->envelopes[$identity]);
    }

    public function get(string $identity): ?ContributionEnvelope
    {
        return $this->envelopes[$identity] ?? null;
    }

    public function getByKind(ContributionKind $kind): array
    {
        $results = [];
        foreach ($this->envelopes as $envelope) {
            if ($envelope->getKind() === $kind) {
                $results[] = $envelope;
            }
        }

        return $results;
    }

    public function getByOwner(string $ownerId): array
    {
        $results = [];
        foreach ($this->envelopes as $envelope) {
            if ($envelope->getOwnerId() === $ownerId) {
                $results[] = $envelope;
            }
        }

        return $results;
    }

    public function getByOwnerAndKind(string $ownerId, ContributionKind $kind): array
    {
        $results = [];
        foreach ($this->envelopes as $envelope) {
            if ($envelope->getOwnerId() === $ownerId && $envelope->getKind() === $kind) {
                $results[] = $envelope;
            }
        }

        return $results;
    }

    public function getRoutes(): array
    {
        return $this->routes;
    }

    public function getMiddlewares(): array
    {
        return $this->middlewares;
    }

    public function getViews(): array
    {
        return $this->views;
    }

    public function getTranslations(): array
    {
        return $this->translations;
    }

    public function getAssets(): array
    {
        return $this->assets;
    }

    public function getCommands(): array
    {
        return $this->commands;
    }

    public function getListeners(): array
    {
        return $this->listeners;
    }

    public function getSchedules(): array
    {
        return $this->schedules;
    }

    public function getPermissions(): array
    {
        return $this->permissions;
    }

    public function getMenus(): array
    {
        return $this->menus;
    }

    public function getSlots(): array
    {
        return $this->slots;
    }

    public function getHealthChecks(): array
    {
        return $this->healthChecks;
    }

    public function getSeo(): array
    {
        return $this->seo;
    }

    public function getSitemaps(): array
    {
        return $this->sitemaps;
    }

    public function getMigrations(): array
    {
        return $this->migrations;
    }

    public function all(): array
    {
        return $this->envelopes;
    }

    public function count(): int
    {
        return count($this->envelopes);
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->envelopes);
    }
}
