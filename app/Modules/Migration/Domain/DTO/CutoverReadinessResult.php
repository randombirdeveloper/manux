<?php

declare(strict_types=1);

namespace App\Modules\Migration\Domain\DTO;

final class CutoverReadinessResult
{
    public function __construct(
        public readonly bool $ready,
        public readonly array $blockers = [],
        public readonly array $warnings = [],
        public readonly array $reconciliationStats = []
    ) {
    }

    public function toArray(): array
    {
        return [
            'ready' => $this->ready,
            'blockers' => $this->blockers,
            'warnings' => $this->warnings,
            'reconciliation_stats' => $this->reconciliationStats,
        ];
    }
}
