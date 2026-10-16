<?php

declare(strict_types=1);

namespace App\View\UI;

use App\Core\FileLoader;

final class BadgeBuilder
{
    private string $label;
    private string $variant;
    private ?string $icon = null;
    private string $extraClass = '';
    private array $attrs = [];

    public function __construct(string $label, string $variant = 'primary')
    {
        $this->label = $label;
        $this->variant = $variant;
    }

    public static function create(string $label, string $variant = 'primary'): self
    {
        return new self($label, $variant);
    }

    public function icon(?string $icon): self
    {
        $this->icon = $icon;
        return $this;
    }

    public function extraClass(string $class): self
    {
        $this->extraClass = trim($this->extraClass . ' ' . $class);
        return $this;
    }

    public function attr(string $name, string $value): self
    {
        $this->attrs[$name] = $value;
        return $this;
    }

    public function attrs(array $attrs): self
    {
        foreach ($attrs as $k => $v) {
            $this->attrs[(string)$k] = (string)$v;
        }
        return $this;
    }

    public function render(): string
    {
        $variantClass = match ($this->variant) {
            'success' => 'badge--success',
            'warning' => 'badge--warning',
            'danger', 'error', 'rose' => 'badge--danger',
            'secondary', 'slate', 'muted' => 'badge--secondary',
            'emerald' => 'badge-emerald',
            'amber' => 'badge-amber',
            'brand' => 'badge-primary',
            default => 'badge--primary',
        };

        return trim(FileLoader::capture('theme.default.ui.badge', [
            'label' => $this->label,
            'variantClass' => $variantClass,
            'icon' => $this->icon,
            'extraClass' => $this->extraClass,
            'attrs' => $this->attrs,
        ]));
    }

    public static function make(
        string $label,
        string $variant = 'primary',
        ?string $icon = null,
        string $extraClass = '',
        array $attrs = []
    ): string {
        return self::create($label, $variant)
            ->icon($icon)
            ->extraClass($extraClass)
            ->attrs($attrs)
            ->render();
    }
}
