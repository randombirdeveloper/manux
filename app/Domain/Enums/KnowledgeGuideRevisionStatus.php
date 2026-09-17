<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use InvalidArgumentException;

enum KnowledgeGuideRevisionStatus: int
{
    case DRAFT = 0;
    case REVIEW = 1;
    case PUBLISHED = 2;
    case REJECTED = 3;
    case ARCHIVED = 4;

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'knowledge_guide_revision.status.draft',
            self::REVIEW => 'knowledge_guide_revision.status.review',
            self::PUBLISHED => 'knowledge_guide_revision.status.published',
            self::REJECTED => 'knowledge_guide_revision.status.rejected',
            self::ARCHIVED => 'knowledge_guide_revision.status.archived',
        };
    }

    public function toLegacyString(): string
    {
        return match ($this) {
            self::DRAFT => 'draft',
            self::REVIEW => 'review',
            self::PUBLISHED => 'published',
            self::REJECTED => 'rejected',
            self::ARCHIVED => 'archived',
        };
    }

    public static function fromLegacyString(string $value): self
    {
        return match (strtolower(trim($value))) {
            'draft' => self::DRAFT,
            'review' => self::REVIEW,
            'published' => self::PUBLISHED,
            'rejected' => self::REJECTED,
            'archived' => self::ARCHIVED,
            default => throw new InvalidArgumentException("Unknown knowledge guide revision status: {$value}"),
        };
    }

    public static function fromValue(int|string|self $value): self
    {
        if ($value instanceof self) {
            return $value;
        }

        if (is_int($value) || ctype_digit(ltrim((string)$value, '-'))) {
            $status = self::tryFrom((int)$value);
            if ($status !== null) {
                return $status;
            }
            throw new InvalidArgumentException("Invalid knowledge guide revision status integer: {$value}");
        }

        return self::fromLegacyString((string)$value);
    }

    public static function tryFromValue(int|string|self|null $value): ?self
    {
        if ($value === null) {
            return null;
        }
        try {
            return self::fromValue($value);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    
    public static function values(): array
    {
        return array_map(fn(self $case) => $case->value, self::cases());
    }

    
    public static function legacyStringMap(): array
    {
        $map = [];
        foreach (self::cases() as $case) {
            $map[$case->toLegacyString()] = $case->value;
        }
        return $map;
    }

    
    public static function intToLegacyStringMap(): array
    {
        $map = [];
        foreach (self::cases() as $case) {
            $map[$case->value] = $case->toLegacyString();
        }
        return $map;
    }
}
