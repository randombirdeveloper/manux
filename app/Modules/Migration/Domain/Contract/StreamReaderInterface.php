<?php

declare(strict_types=1);

namespace App\Modules\Migration\Domain\Contract;

interface StreamReaderInterface
{
    public function getEntityType(): string;

    public function getTotalCount(): int;

    public function readBatch(int $limit, ?array $cursor = null): array;
}
