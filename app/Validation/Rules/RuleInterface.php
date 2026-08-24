<?php

declare(strict_types=1);

namespace App\Validation\Rules;

interface RuleInterface
{
    public function validate(string $field, mixed $value, array $params = [], array $data = []): bool;
    public function message(string $field, array $params = []): string;
}

