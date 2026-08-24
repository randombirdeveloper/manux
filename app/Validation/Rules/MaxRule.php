<?php

declare(strict_types=1);

namespace App\Validation\Rules;

class MaxRule implements RuleInterface
{
    public function validate(string $field, mixed $value, array $params = [], array $data = []): bool
    {
        if ($value === null || $value === '' || empty($params)) {
            return true;
        }
        $max = (int)$params[0];
        if (is_numeric($value)) {
            return (float)$value <= $max;
        }
        return mb_strlen((string)$value) <= $max;
    }

    public function message(string $field, array $params = []): string
    {
        return 'validation.max';
    }
}

