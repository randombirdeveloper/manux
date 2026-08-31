<?php

declare(strict_types=1);

namespace App\Moderation;

use App\Application\Contracts\ReportRepositoryInterface;
use App\Domain\Entities\Report;

class ReportManager
{
    private ReportRepositoryInterface $reports;

    public function __construct(?ReportRepositoryInterface $reports = null)
    {
        $this->reports = $reports ?? app(ReportRepositoryInterface::class);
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

        $this->reports->save($report);
        return $report;
    }

    public function resolveReport(int $reportId, string $status = 'resolved'): Report
    {

        $report = $this->reports->findById($reportId);
        if ($report === null) {
            throw new \InvalidArgumentException(__('messages.not_found'));
        }

        $report->status = $status;
        $this->reports->save($report);
        return $report;
    }

    public function getPendingReports(): array
    {
        return $this->reports->findPending();
    }
}
