<?php

declare(strict_types=1);

namespace App\Form;

use App\Form\Contracts\FormFieldInterface;

final readonly class FormField implements FormFieldInterface
{
    public function __construct(
        private string $name,
        private string $type,
        private string $label,
        private mixed $value = null
    ) {
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getValue(): mixed
    {
        return $this->value;
    }
}
