<?php

declare(strict_types=1);

namespace App\Form\Contracts;

interface FormFieldInterface
{
    public function getName(): string;

    public function getType(): string;

    public function getLabel(): string;

    public function getValue(): mixed;
}
