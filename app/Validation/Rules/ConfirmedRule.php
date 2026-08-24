<?php

declare(strict_types=1);

namespace App\Validation\Rules;

class ConfirmedRule implements RuleInterface
{
    public function validate(string $field, mixed $value, array $params = [], array $data = []): bool
    {
        $confirmationField = $field . '_confirmation';
        return isset($data[$confirmationField]) && $value === $data[$confirmationField];
    }

    public function message(string $field, array $params = []): string
    {
        return __('validation.confirmed', ['field' => $field]);
    }
}

