<?php

declare(strict_types=1);

namespace App\Navigation;

use App\Core\Features\FeatureRegistry;
use App\Domain\Enums\AdminNavGroup;
use Framework\Contracts\Extension\MenuContributorInterface;
use Framework\Contracts\Extension\NavigationContribution;

final class AdminNavigationRegistry
{
    private static ?self $defaultInstance = null;

    private array $items = [];

    private bool $featureContributionsLoaded = false;

    private bool $hasExtensionSources = false;

    public static function getDefaultInstance(): self
    {
        if (self::$defaultInstance === null) {
            self::$defaultInstance = new self();
        }

        return self::$defaultInstance;
    }

    public static function setInstance(?self $instance): void
    {
        self::$defaultInstance = $instance;
    }

    public function register(AdminNavItem $item): void
    {
        $this->items[$item->key] = $item;
    }

    public function registerContribution(AdminNavItem|NavigationContribution|array $contribution, ?string $ownerId = null): void
    {
        $this->hasExtensionSources = true;
        if ($contribution instanceof AdminNavItem) {
            $this->register($contribution);
            return;
        }

        if ($contribution instanceof NavigationContribution) {
            $this->register(AdminNavItem::fromContribution($contribution, $ownerId));
            return;
        }

        $this->register(AdminNavItem::fromArray($contribution, $ownerId));
    }

    public function find(string $key): ?AdminNavItem
    {
        $this->ensureFeatureContributionsLoaded();
        return $this->items[$key] ?? null;
    }

    public function all(): array
    {
        $this->ensureFeatureContributionsLoaded();
        $list = array_values($this->items);
        usort($list, static function (AdminNavItem $left, AdminNavItem $right): int {
            $groupCompare = $left->group->order() <=> $right->group->order();
            if ($groupCompare !== 0) {
                return $groupCompare;
            }

            $orderCompare = $left->order <=> $right->order;
            if ($orderCompare !== 0) {
                return $orderCompare;
            }

            return strcmp($left->key, $right->key);
        });

        return $list;
    }

    public function forGroup(AdminNavGroup|string $group): array
    {
        $resolvedGroup = $group instanceof AdminNavGroup ? $group : AdminNavGroup::fromValue($group);
        $filtered = [];

        foreach ($this->all() as $item) {
            if ($item->group === $resolvedGroup) {
                $filtered[] = $item;
            }
        }

        return $filtered;
    }

    public function removeByExtension(string $extensionNamespace): void
    {
        foreach ($this->items as $key => $item) {
            if ($item->extensionNamespace === $extensionNamespace) {
                unset($this->items[$key]);
            }
        }
    }

    public function markExtensionManaged(): void
    {
        $this->hasExtensionSources = true;
    }

    public function reloadExtension(string $extensionNamespace): void
    {
        $this->removeByExtension($extensionNamespace);
        \App\Core\Routing\RouteCatalog::getDefaultInstance()->loadFromFeatures($extensionNamespace);
        \App\Core\View\ViewRegistry::getDefaultInstance()->loadFromFeatures($extensionNamespace);
        \App\Core\I18n\TranslationSourceRegistry::getDefaultInstance()->loadFromFeatures($extensionNamespace);
        $registry = FeatureRegistry::getDefaultInstance();
        if (!$registry->hasManifest($extensionNamespace)) {
            return;
        }

        $provider = $registry->getProvider($extensionNamespace);
        $this->loadFromProvider($provider, $extensionNamespace);
    }

    public function reset(): void
    {
        $this->items = [];
        $this->featureContributionsLoaded = false;
        $this->hasExtensionSources = false;
    }

    private function ensureFeatureContributionsLoaded(): void
    {
        if ($this->featureContributionsLoaded) {
            return;
        }

        $this->featureContributionsLoaded = true;
        if ($this->hasExtensionSources) {
            return;
        }

        $registry = FeatureRegistry::getDefaultInstance();

        foreach ($registry->getManifests() as $manifest) {
            if (!$registry->hasManifest($manifest->getId())) {
                continue;
            }

            $provider = $registry->getProvider($manifest->getId());
            $this->loadFromProvider($provider, $manifest->getId());
        }
    }

    private function loadFromProvider(object $provider, string $ownerId): void
    {
        if (!$provider instanceof MenuContributorInterface && !method_exists($provider, 'menuItems')) {
            return;
        }

        foreach ($provider->menuItems() as $contribution) {
            if ($contribution instanceof AdminNavItem) {
                if (!isset($this->items[$contribution->key])) {
                    $this->register($contribution);
                }
                continue;
            }

            if ($contribution instanceof NavigationContribution || is_array($contribution)) {
                $this->registerContribution($contribution, $ownerId);
            }
        }
    }
}
