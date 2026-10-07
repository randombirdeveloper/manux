<?php

declare(strict_types=1);

namespace App\View\ViewModels\Forms;

final class SelectOptionViewModel
{
    public function __construct(
        public readonly string|int $value,
        public readonly string $label,
        public readonly bool $selected = false,
        public readonly bool $disabled = false,
        public readonly ?string $group = null
    ) {
    }

    public function toArray(): array
    {
        return [
            'value' => $this->value,
            'label' => $this->label,
            'selected' => $this->selected,
            'disabled' => $this->disabled,
            'group' => $this->group,
        ];
    }
}
