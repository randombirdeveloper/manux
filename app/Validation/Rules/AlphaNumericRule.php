<?php

declare(strict_types=1);

namespace App\Validation\Rules;

class AlphaNumericRule implements RuleInterface
{
    public function validate(string $field, mixed $value, array $params = [], array $data = []): bool
    {
        if ($value === null || $value === '') {
            return true;
        }
        return preg_match('/^[\pL\pN_]+$/u', (string)$value) === 1;
    }

    public function message(string $field, array $params = []): string
    {
        return 'validation.alpha_numeric';
    }
}

