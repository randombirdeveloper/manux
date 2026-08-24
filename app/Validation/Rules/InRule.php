<?php

declare(strict_types=1);

namespace App\Validation\Rules;

class InRule implements RuleInterface
{
    public function validate(string $field, mixed $value, array $params = [], array $data = []): bool
    {
        if ($value === null || $value === '') {
            return true;
        }
        return in_array((string)$value, $params, true);
    }

    public function message(string $field, array $params = []): string
    {
        return __('validation.in', ['field' => $field, 'values' => implode(', ', $params)]);
    }
}

