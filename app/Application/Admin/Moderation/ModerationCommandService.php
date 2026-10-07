<?php

declare(strict_types=1);

namespace App\Application\Admin\Moderation;

use App\Domain\Entities\Report;
use App\Modules\Moderation\Domain\Repository\ReportRepositoryInterface;
use App\Shared\Application\Transaction\TransactionManagerInterface;

final class ModerationCommandService
{
    public function __construct(
        private readonly ReportRepositoryInterface $reports,
        private readonly ?TransactionManagerInterface $transactionManager = null
    ) {
    }

    public function resolve(int $id): bool
    {
        return $this->transactional(function () use ($id): bool {
            $report = $this->reports->find($id);
            if (!$report instanceof Report) {
                return false;
            }

            $report->setStatus(\App\Domain\Enums\ReportStatus::RESOLVED);
            $this->reports->save($report);
            return true;
        });
    }

    public function dismiss(int $id): bool
    {
        return $this->transactional(function () use ($id): bool {
            $report = $this->reports->find($id);
            if (!$report instanceof Report) {
                return false;
            }

            $report->setStatus(\App\Domain\Enums\ReportStatus::DISMISSED);
            $this->reports->save($report);
            return true;
        });
    }

    private function transactional(callable $callback): mixed
    {
        if ($this->transactionManager !== null) {
            return $this->transactionManager->transactional($callback);
        }

        return $callback();
    }
}
