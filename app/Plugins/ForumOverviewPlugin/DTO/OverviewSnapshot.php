<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin\DTO;

final class OverviewSnapshot
{
    public function __construct(
        public readonly string $tenantKey,
        public readonly array $data,
        public readonly string $generatedAt
    ) {
    }

    public function get(string $block): array
    {
        return $this->getBlockData($block);
    }

    public function getBlockData(string $block): array
    {
        $val = $this->data[$block] ?? [];
        return is_array($val) ? $val : [];
    }

    public function hasBlockData(string $block): bool
    {
        return !empty($this->data[$block]);
    }

    public function all(): array
    {
        return $this->data;
    }
}
