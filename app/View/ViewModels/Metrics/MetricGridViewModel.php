<?php

declare(strict_types=1);

namespace App\View\ViewModels\Metrics;

final class MetricGridViewModel
{
    private array $items;
    private int $columns;
    private string $variant;
    private string $ariaLabelKey;
    private array $attributes;

    public function __construct(
        array $items = [],
        int $columns = 4,
        string $variant = 'forum',
        string $ariaLabelKey = 'theme.sidebar.statistics',
        array $attributes = []
    ) {
        $this->items = array_values($items);
        $this->columns = max(1, min(4, $columns));
        $this->variant = $variant;
        $this->ariaLabelKey = $ariaLabelKey;
        $this->attributes = $attributes;
    }

    public function getItems(): array
    {
        return $this->items;
    }

    public function getColumns(): int
    {
        return $this->columns;
    }

    public function getVariant(): string
    {
        return $this->variant;
    }

    public function getAriaLabelKey(): string
    {
        return $this->ariaLabelKey;
    }

    public function getAttributes(): array
    {
        return $this->attributes;
    }

    public function toArray(): array
    {
        return [
            'items' => array_map(static fn (MetricCardViewModel $item): array => $item->toArray(), $this->items),
            'columns' => $this->columns,
            'variant' => $this->variant,
            'ariaLabelKey' => $this->ariaLabelKey,
            'attributes' => $this->attributes,
        ];
    }
}
