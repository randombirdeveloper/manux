<?php

declare(strict_types=1);

namespace App\Modules\Migration\Domain\DTO;

final class BatchImportResult
{
    public function __construct(
        public readonly int $importedCount,
        public readonly int $skippedCount = 0,
        public readonly int $failedCount = 0,
        public readonly array $issues = [],
        public readonly ?array $nextCursor = null
    ) {
    }

    public static function success(int $count, ?array $nextCursor = null): self
    {
        return new self($count, 0, 0, [], $nextCursor);
    }
}
