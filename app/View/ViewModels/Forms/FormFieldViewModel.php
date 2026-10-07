<?php

declare(strict_types=1);

namespace App\View\ViewModels\Forms;

final class FormFieldViewModel
{
    public function __construct(
        public readonly string $name,
        public readonly string $label,
        public readonly string $type = 'text',
        public readonly mixed $value = null,
        public readonly ?string $placeholder = null,
        public readonly ?string $helpText = null,
        public readonly ?string $error = null,
        public readonly bool $required = false,
        public readonly bool $disabled = false,
        public readonly array $options = [],
        public readonly array $attributes = []
    ) {
    }

    public function hasError(): bool
    {
        return $this->error !== null && $this->error !== '';
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'label' => $this->label,
            'type' => $this->type,
            'value' => $this->value,
            'placeholder' => $this->placeholder,
            'help_text' => $this->helpText,
            'error' => $this->error,
            'has_error' => $this->hasError(),
            'required' => $this->required,
            'disabled' => $this->disabled,
            'options' => $this->options,
            'attributes' => $this->attributes,
        ];
    }
}
