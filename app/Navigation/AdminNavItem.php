<?php

declare(strict_types=1);

namespace App\Navigation;

use App\Domain\Enums\AdminNavGroup;
use Framework\Contracts\Extension\NavigationContribution;

final readonly class AdminNavItem
{
    public function __construct(
        public string $key,
        public string $routeName,
        public string $labelKey,
        public string $iconClass,
        public AdminNavGroup $group,
        public int $order = 100,
        public ?string $permission = null,
        public ?string $extensionNamespace = null,
        public ?string $parentKey = null,
        public array $children = [],
        public ?string $badgeText = null,
    ) {
    }

    public function toSidebarArray(): array
    {
        $resolvedChildren = [];
        foreach ($this->children as $child) {
            if ($child instanceof self) {
                $resolvedChildren[] = $child->toSidebarArray();
            } elseif (is_array($child)) {
                $resolvedChildren[] = $child;
            }
        }

        $item = [
            'key' => $this->key,
            'label' => $this->labelKey,
            'icon' => $this->iconClass,
            'route' => $this->routeName,
            'order' => $this->order,
        ];

        if ($this->permission !== null && $this->permission !== '') {
            $item['permission'] = $this->permission;
        }

        if ($this->extensionNamespace !== null && $this->extensionNamespace !== '') {
            $item['plugin'] = $this->extensionNamespace;
        }

        if ($resolvedChildren !== []) {
            $item['children'] = $resolvedChildren;
        }

        if ($this->badgeText !== null && $this->badgeText !== '') {
            $item['badge'] = $this->badgeText;
        }

        return $item;
    }

    public static function fromContribution(NavigationContribution $contribution, ?string $defaultExtension = null): self
    {
        $group = AdminNavGroup::tryFromValue($contribution->getLocation()) ?? AdminNavGroup::SYSTEM;
        $id = $contribution->getId();
        $url = $contribution->getUrl();
        $key = $id !== ''
            ? $id
            : str_replace(['admin.', 'admin_'], '', $url);

        return new self(
            key: $key,
            routeName: $url,
            labelKey: $contribution->getLabel(),
            iconClass: $contribution->getIcon() ?? 'fa-puzzle-piece',
            group: $group,
            order: $contribution->getOrder(),
            permission: $contribution->getPermission(),
            extensionNamespace: $defaultExtension ?? ($contribution->getOwner() !== '' ? $contribution->getOwner() : null),
            badgeText: $contribution->getBadge(),
        );
    }

    public static function fromArray(array $data, ?string $defaultExtension = null): self
    {
        $groupRaw = $data['group'] ?? $data['groupKey'] ?? AdminNavGroup::SYSTEM->value;
        $group = $groupRaw instanceof AdminNavGroup
            ? $groupRaw
            : (AdminNavGroup::tryFromValue((string)$groupRaw) ?? AdminNavGroup::SYSTEM);

        $routeName = (string)($data['routeName'] ?? $data['route'] ?? '');
        $key = (string)($data['key'] ?? str_replace(['admin.', 'admin_'], '', $routeName));

        return new self(
            key: $key,
            routeName: $routeName,
            labelKey: (string)($data['labelKey'] ?? $data['label'] ?? $key),
            iconClass: (string)($data['iconClass'] ?? $data['icon'] ?? 'fa-puzzle-piece'),
            group: $group,
            order: (int)($data['order'] ?? 100),
            permission: isset($data['permission']) && is_string($data['permission']) && $data['permission'] !== '' ? $data['permission'] : null,
            extensionNamespace: isset($data['extensionNamespace']) && is_string($data['extensionNamespace']) && $data['extensionNamespace'] !== ''
                ? $data['extensionNamespace']
                : (isset($data['plugin']) && is_string($data['plugin']) && $data['plugin'] !== '' ? $data['plugin'] : $defaultExtension),
            parentKey: isset($data['parentKey']) && is_string($data['parentKey']) && $data['parentKey'] !== '' ? $data['parentKey'] : null,
            children: is_array($data['children'] ?? null) ? $data['children'] : [],
            badgeText: isset($data['badgeText']) && is_string($data['badgeText']) && $data['badgeText'] !== '' ? $data['badgeText'] : null,
        );
    }
}
