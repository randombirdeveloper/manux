<?php

declare(strict_types=1);

namespace App\Validation\Rules;

class FileRule implements RuleInterface
{
    public function validate(string $field, mixed $value, array $params = [], array $data = []): bool
    {
        if ($value === null || $value === '') {
            return true;
        }
        return is_string($value) && strlen($value) > 0;
    }

    public function message(string $field, array $params = []): string
    {
        return 'validation.file';
    }
}

