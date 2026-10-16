<?php

declare(strict_types=1);

namespace App\View\Components;

use JsonSerializable;

class ComponentContract implements JsonSerializable
{
    public function __construct(
        public readonly string $name,
        public readonly string $type = 'component',
        public readonly string $category = 'general',
        public readonly string $icon = 'fa-cube',
        public readonly array $allowedContainers = ['*'],
        public readonly array $allowedChildren = [],
        public readonly bool $isSingleton = false,
        public readonly bool $isRequired = false,
        public readonly array $requiredPermissions = [],
        public readonly array $supportedPageContexts = ['*'],
        public readonly array $responsiveCapabilities = ['visibility', 'order', 'span'],
        public readonly array $defaultProps = [],
        public readonly array $editableProps = [],
        public readonly ?string $ownerPlugin = null,
        public readonly bool $canSelect = true,
        public readonly bool $canMove = true,
        public readonly bool $canHide = true,
        public readonly bool $canRemove = true,
        public readonly bool $acceptsChildren = false,
        public readonly array $subItems = [],
        public readonly ?string $templateId = null
    ) {
    }

    public function canBeChildOf(string $containerRoleOrType): bool
    {
        if (in_array('*', $this->allowedContainers, true)) {
            return true;
        }
        return in_array($containerRoleOrType, $this->allowedContainers, true);
    }

    public function canAcceptChild(string $childNameOrType): bool
    {
        if ($this->type !== 'container' && !$this->acceptsChildren) {
            return false;
        }
        if (in_array('*', $this->allowedChildren, true)) {
            return true;
        }
        return in_array($childNameOrType, $this->allowedChildren, true);
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'type' => $this->type,
            'category' => $this->category,
            'icon' => $this->icon,
            'allowed_containers' => $this->allowedContainers,
            'allowed_children' => $this->allowedChildren,
            'is_singleton' => $this->isSingleton,
            'is_required' => $this->isRequired,
            'required_permissions' => $this->requiredPermissions,
            'supported_page_contexts' => $this->supportedPageContexts,
            'responsive_capabilities' => $this->responsiveCapabilities,
            'default_props' => $this->defaultProps,
            'editable_props' => $this->editableProps,
            'owner_plugin' => $this->ownerPlugin,
            'can_select' => $this->canSelect,
            'can_move' => $this->canMove,
            'can_hide' => $this->canHide,
            'can_remove' => $this->canRemove && !$this->isRequired,
            'accepts_children' => $this->acceptsChildren || $this->type === 'container',
            'sub_items' => $this->subItems,
            'template_id' => $this->templateId,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
