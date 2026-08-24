<?php

declare(strict_types=1);

namespace App\Validation\Rules;

class DateRule implements RuleInterface
{
    public function validate(string $field, mixed $value, array $params = [], array $data = []): bool
    {
        if ($value === null || $value === '') {
            return true;
        }
        return strtotime((string)$value) !== false;
    }

    public function message(string $field, array $params = []): string
    {
        return 'validation.date';
    }
}

