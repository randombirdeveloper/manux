<?php

declare(strict_types=1);

namespace App\Validation\Rules;

class MinRule implements RuleInterface
{
    public function validate(string $field, mixed $value, array $params = [], array $data = []): bool
    {
        if ($value === null || $value === '' || empty($params)) {
            return true;
        }
        $min = (int)$params[0];
        if (is_numeric($value)) {
            return (float)$value >= $min;
        }
        return mb_strlen((string)$value) >= $min;
    }

    public function message(string $field, array $params = []): string
    {
        return 'validation.min';
    }
}

