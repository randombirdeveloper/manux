<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\Report;

interface ReportRepositoryInterface extends \App\Modules\Moderation\Domain\Repository\ReportRepositoryInterface
{
    public function findById(int $id): ?Report;
}
