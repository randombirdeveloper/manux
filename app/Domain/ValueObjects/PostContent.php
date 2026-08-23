<?php

declare(strict_types=1);

namespace App\Domain\ValueObjects;

use App\Security\XssFilter;
use InvalidArgumentException;

final class PostContent
{
    private string $raw;
    private string $sanitized;

    public function __construct(string $content, int $minLength = 3, int $maxLength = 50000)
    {
        $trimmed = trim($content);
        $length = mb_strlen($trimmed);

        if ($length < $minLength) {
            throw new InvalidArgumentException(sprintf('Post content must be at least %d characters.', $minLength));
        }

        if ($length > $maxLength) {
            throw new InvalidArgumentException(sprintf('Post content cannot exceed %d characters.', $maxLength));
        }

        $this->raw = $trimmed;
        /** @var string $sanitized */
        $sanitized = XssFilter::sanitize($trimmed);
        $this->sanitized = $sanitized;
    }

    public function getRaw(): string
    {
        return $this->raw;
    }

    public function getSanitized(): string
    {
        return $this->sanitized;
    }

    public function equals(self $other): bool
    {
        return $this->raw === $other->raw;
    }

    public function __toString(): string
    {
        return $this->sanitized;
    }
}
