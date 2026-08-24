<?php

declare(strict_types=1);

namespace App\Validation\Rules;

class AlphaRule implements RuleInterface
{
    public function validate(string $field, mixed $value, array $params = [], array $data = []): bool
    {
        if ($value === null || $value === '') {
            return true;
        }
        return preg_match('/^[\pL]+$/u', (string)$value) === 1;
    }

    public function message(string $field, array $params = []): string
    {
        return 'validation.alpha';
    }
}

