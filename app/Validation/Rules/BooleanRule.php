<?php

declare(strict_types=1);

namespace App\Validation\Rules;

class BooleanRule implements RuleInterface
{
    public function validate(string $field, mixed $value, array $params = [], array $data = []): bool
    {
        if ($value === null || $value === '') {
            return true;
        }
        $acceptable = [true, false, 1, 0, '1', '0', 'true', 'false'];
        return in_array($value, $acceptable, true);
    }

    public function message(string $field, array $params = []): string
    {
        return 'validation.boolean';
    }
}

