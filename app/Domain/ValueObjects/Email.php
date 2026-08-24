<?php

declare(strict_types=1);

namespace App\Domain\ValueObjects;

use InvalidArgumentException;

final class Email
{
    private string $value;

    public function __construct(string $value)
    {
        $filtered = filter_var(trim($value), FILTER_VALIDATE_EMAIL);
        if ($filtered === false) {
            throw new InvalidArgumentException(sprintf('Invalid email address provided: "%s"', $value));
        }
        $this->value = strtolower($filtered);
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function getDomain(): string
    {
        $parts = explode('@', $this->value);
        return $parts[1] ?? '';
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}

