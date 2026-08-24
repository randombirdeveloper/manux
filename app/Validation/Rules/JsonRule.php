<?php

declare(strict_types=1);

namespace App\Validation\Rules;

class JsonRule implements RuleInterface
{
    public function validate(string $field, mixed $value, array $params = [], array $data = []): bool
    {
        if ($value === null || $value === '') {
            return true;
        }
        if (!is_string($value)) {
            return false;
        }
        json_decode($value);
        return json_last_error() === JSON_ERROR_NONE;
    }

    public function message(string $field, array $params = []): string
    {
        return 'validation.json';
    }
}

