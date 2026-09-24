<?php

declare(strict_types=1);

namespace App\Plugins\BadgePlugin\Domain;

use InvalidArgumentException;

final class BadgeRule
{
    public const TYPE_EPISODES_WATCHED = 'episodes_watched';
    public const TYPE_CHAPTERS_READ = 'chapters_read';
    public const TYPE_REPUTATION = 'reputation';
    public const TYPE_LORE_APPROVED = 'lore_approved';
    public const TYPE_GENRE_COUNT = 'genre_count';
    public const TYPE_CUSTOM = 'custom';

    private const ALLOWED_TYPES = [
        self::TYPE_EPISODES_WATCHED,
        self::TYPE_CHAPTERS_READ,
        self::TYPE_REPUTATION,
        self::TYPE_LORE_APPROVED,
        self::TYPE_GENRE_COUNT,
        self::TYPE_CUSTOM,
    ];

    public function __construct(
        private readonly string $type,
        private readonly float $threshold,
        private readonly ?string $targetKey = null,
        private readonly ?string $description = null
    ) {
        if (!in_array($this->type, self::ALLOWED_TYPES, true)) {
            throw new InvalidArgumentException("Invalid badge rule type: {$this->type}");
        }

        if ($this->threshold < 0) {
            throw new InvalidArgumentException("Badge rule threshold cannot be negative: {$this->threshold}");
        }
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getThreshold(): float
    {
        return $this->threshold;
    }

    public function getTargetKey(): ?string
    {
        return $this->targetKey;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public static function fromArray(array $data): self
    {
        $type = (string)($data['type'] ?? self::TYPE_REPUTATION);
        $threshold = (float)($data['threshold'] ?? 0);
        $targetKey = isset($data['target_key']) ? (string)$data['target_key'] : null;
        $description = isset($data['description']) ? (string)$data['description'] : null;

        return new self($type, $threshold, $targetKey, $description);
    }

    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'threshold' => $this->threshold,
            'target_key' => $this->targetKey,
            'description' => $this->description,
        ];
    }
}
