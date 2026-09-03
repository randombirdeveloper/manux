<?php

declare(strict_types=1);

namespace App\Domain\ValueObjects;

use InvalidArgumentException;

final class Slug
{
    private string $value;

    public static function fromTitle(string $title): self
    {
        return new self($title);
    }

    public function __construct(string $title)
    {
        $slug = self::slugify($title);
        if ($slug === '') {
            throw new InvalidArgumentException(sprintf('Cannot generate a valid slug from string: "%s"', $title));
        }
        $this->value = $slug;
    }

    public static function slugify(string $text): string
    {
        $text = mb_strtolower(trim($text));
        $text = str_replace(
            ['ç', 'ğ', 'ı', 'ö', 'ş', 'ü', 'Ç', 'Ğ', 'İ', 'Ö', 'Ş', 'Ü'],
            ['c', 'g', 'i', 'o', 's', 'u', 'c', 'g', 'i', 'o', 's', 'u'],
            $text
        );
        $text = (string)preg_replace('/[^a-z0-9\s-]/', '', $text);
        $text = (string)preg_replace('/[\s-]+/', '-', $text);
        return trim($text, '-');
    }

    public function getValue(): string
    {
        return $this->value;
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

