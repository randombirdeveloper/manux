<?php

declare(strict_types=1);

namespace App\Validation\Rules;

class ImageRule implements RuleInterface
{
    public function validate(string $field, mixed $value, array $params = [], array $data = []): bool
    {
        if ($value === null || $value === '') {
            return true;
        }
        $val = strtolower((string)$value);
        $extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
        foreach ($extensions as $ext) {
            if (str_ends_with($val, ".{$ext}")) {
                return true;
            }
        }
        return false;
    }

    public function message(string $field, array $params = []): string
    {
        return 'validation.image';
    }
}

