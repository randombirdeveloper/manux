<?php

declare(strict_types=1);

namespace App\Moderation;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Report;

class ReportManager
{
    private EntityStoreInterface $em;

    public function __construct(?EntityStoreInterface $em = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
    }

    public function submitReport(int $reporterId, string $targetType, int $targetId, string $reason): Report
    {
        $report = new Report();
        $report->reporter_id = $reporterId;
        $report->target_type = $targetType;
        $report->target_id = $targetId;
        $report->reason = $reason;
        $report->status = 'pending';
        $report->created_at = date('Y-m-d H:i:s');

        $this->em->save($report);
        return $report;
    }

    public function resolveReport(int $reportId, string $status = 'resolved'): Report
    {

        $report = $this->em->find(Report::class, $reportId);
        if (!$report instanceof Report) {
            throw new \InvalidArgumentException(__('messages.not_found'));
        }

        $report->status = $status;
        $this->em->save($report);
        return $report;
    }

    public function getPendingReports(): array
    {
        return $this->em->findBy(Report::class, ['status' => 'pending'], ['id' => 'DESC']);
    }
}

