<?php

declare(strict_types=1);

namespace App\Database\Query;

use Stringable;

final class Expression implements Stringable
{
    public function __construct(private readonly string $value)
    {
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
