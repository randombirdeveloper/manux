<?php

declare(strict_types=1);

namespace App\Application\Admin\Moderation;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Report;
use App\Domain\Entities\User;

final class ModerationQueryService
{
    public function __construct(
        private readonly EntityStoreInterface $entities
    ) {}

    public function getReports(int $limit = 50): array
    {
        return $this->entities->findBy(Report::class, [], ['id' => 'DESC'], $limit);
    }

    public function getReport(int $id): ?Report
    {
        $report = $this->entities->find(Report::class, $id);
        return $report instanceof Report ? $report : null;
    }

    public function getReporter(int $reporterId): ?User
    {
        $user = $this->entities->find(User::class, $reporterId);
        return $user instanceof User ? $user : null;
    }
}
