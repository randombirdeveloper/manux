<?php

declare(strict_types=1);

namespace App\Validation\Rules;

use App\Validation\ValidationPresenceVerifierInterface;

class UniqueRule implements RuleInterface
{
    public function __construct(
        private ?ValidationPresenceVerifierInterface $verifier = null
    ) {
    }

    public function validate(string $field, mixed $value, array $params = [], array $data = []): bool
    {
        if ($value === null || $value === '' || empty($params) || !$this->verifier) {
            return true;
        }

        $table = $params[0];
        $column = $params[1] ?? $field;
        $exceptId = $params[2] ?? null;

        return $this->verifier->getCount($table, $column, $value, $exceptId) === 0;
    }

    public function message(string $field, array $params = []): string
    {
        return 'validation.unique';
    }
}
