<?php

declare(strict_types=1);

namespace App\Domain\ValueObjects;

use InvalidArgumentException;

final class ReputationPoints
{
    private int $points;

    public function __construct(int $points)
    {
        if ($points < 0) {
            throw new InvalidArgumentException('Reputation points cannot be negative.');
        }
        $this->points = $points;
    }

    public function add(int $amount): self
    {
        return new self($this->points + max(0, $amount));
    }

    public function subtract(int $amount): self
    {
        return new self(max(0, $this->points - max(0, $amount)));
    }

    public function getValue(): int
    {
        return $this->points;
    }

    public function equals(self $other): bool
    {
        return $this->points === $other->points;
    }

    public function __toString(): string
    {
        return (string) $this->points;
    }
}

