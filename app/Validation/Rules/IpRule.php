<?php

declare(strict_types=1);

namespace App\Validation\Rules;

class IpRule implements RuleInterface
{
    public function validate(string $field, mixed $value, array $params = [], array $data = []): bool
    {
        if ($value === null || $value === '') {
            return true;
        }
        return filter_var($value, FILTER_VALIDATE_IP) !== false;
    }

    public function message(string $field, array $params = []): string
    {
        return 'validation.ip';
    }
}

