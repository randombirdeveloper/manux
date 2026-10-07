<?php

declare(strict_types=1);

namespace App\Application\Admin\Moderation;

use App\Domain\Entities\Report;
use App\Domain\Entities\User;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Modules\Moderation\Domain\Repository\ReportRepositoryInterface;

final class ModerationQueryService
{
    public function __construct(
        private readonly ReportRepositoryInterface $reports,
        private readonly UserRepositoryInterface $users
    ) {
    }

    public function getReports(int $limit = 50): array
    {
        return $this->reports->findBy([], ['id' => 'DESC'], $limit);
    }

    public function getReport(int $id): ?Report
    {
        $report = $this->reports->find($id);
        return $report instanceof Report ? $report : null;
    }

    public function getReporter(int $reporterId): ?User
    {
        $user = $this->users->find($reporterId);
        return $user instanceof User ? $user : null;
    }
}
