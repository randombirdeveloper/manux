<?php

declare(strict_types=1);

namespace App\Application\Contracts;

use App\Domain\Entities\Report;

interface ReportRepositoryInterface
{
    public function save(Report $report): void;

    public function findById(int $id): ?Report;

    public function findPending(): array;
}
