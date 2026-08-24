<?php

declare(strict_types=1);

namespace App\Validation\Rules;

class RegexRule implements RuleInterface
{
    public function validate(string $field, mixed $value, array $params = [], array $data = []): bool
    {
        if ($value === null || $value === '' || empty($params)) {
            return true;
        }
        $pattern = $params[0];
        return @preg_match($pattern, (string)$value) === 1;
    }

    public function message(string $field, array $params = []): string
    {
        return 'validation.regex';
    }
}

