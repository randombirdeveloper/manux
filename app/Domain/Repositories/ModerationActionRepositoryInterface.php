<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\ModerationAction;

interface ModerationActionRepositoryInterface
{
    public function findByReport(int $reportId, string|int $tenantId = 'default'): array;

    public function save(ModerationAction $action): ModerationAction;
}
