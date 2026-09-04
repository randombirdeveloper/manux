<?php

declare(strict_types=1);

namespace App\Validation;

interface ValidationPresenceVerifierInterface
{
    public function getCount(string $table, string $column, mixed $value, mixed $excludeId = null, ?string $idColumn = null): int;
}
