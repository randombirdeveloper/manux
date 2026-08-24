<?php

declare(strict_types=1);

namespace App\Validation\Rules;

class NumericRule implements RuleInterface
{
    public function validate(string $field, mixed $value, array $params = [], array $data = []): bool
    {
        return $value === null || $value === '' || is_numeric($value);
    }

    public function message(string $field, array $params = []): string
    {
        return __('validation.numeric', ['field' => $field]);
    }
}

