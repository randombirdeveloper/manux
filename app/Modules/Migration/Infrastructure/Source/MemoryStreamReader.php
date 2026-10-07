<?php

declare(strict_types=1);

namespace App\Modules\Migration\Infrastructure\Source;

use App\Modules\Migration\Domain\Contract\StreamReaderInterface;

final class MemoryStreamReader implements StreamReaderInterface
{
    private string $entityType;
    private array $items;

    public function __construct(string $entityType, array $items = [])
    {
        $this->entityType = $entityType;
        $this->items = array_values($items);
    }

    public function getEntityType(): string
    {
        return $this->entityType;
    }

    public function getTotalCount(): int
    {
        return count($this->items);
    }

    public function readBatch(int $limit, ?array $cursor = null): array
    {
        $offset = isset($cursor['offset']) ? (int)$cursor['offset'] : 0;
        $slice = array_slice($this->items, $offset, $limit);
        $newOffset = $offset + count($slice);

        $nextCursor = $newOffset < count($this->items)
            ? ['offset' => $newOffset]
            : null;

        return [
            'items' => $slice,
            'next_cursor' => $nextCursor,
        ];
    }
}
