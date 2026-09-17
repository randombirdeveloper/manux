<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Domain\Enums\ReportStatus;

class Report
{
    public ?int $id = null;
    public int $reporter_id = 0;
    public string $target_type = 'post';
    public int $target_id = 0;
    public string $reason = '';
    public int $status = 0;
    public ?int $assigned_to = null;
    public int $revision = 1;
    public ?string $last_action_at = null;
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->status = ReportStatus::PENDING->value;
    }

    public function getStatus(): ReportStatus
    {
        return ReportStatus::fromValue($this->status);
    }

    public function setStatus(int|string|ReportStatus $status): void
    {
        $this->status = ReportStatus::fromValue($status)->value;
    }

    public function isPending(): bool
    {
        return $this->getStatus() === ReportStatus::PENDING;
    }

    public function isResolved(): bool
    {
        return $this->getStatus() === ReportStatus::RESOLVED;
    }

    public function isDismissed(): bool
    {
        return $this->getStatus() === ReportStatus::DISMISSED;
    }

    public function getTargetType(): \App\Domain\Enums\ReportTargetType
    {
        return \App\Domain\Enums\ReportTargetType::fromOrDefault($this->target_type);
    }

    public function setTargetType(string|\App\Domain\Enums\ReportTargetType $targetType): void
    {
        $this->target_type = $targetType instanceof \App\Domain\Enums\ReportTargetType
            ? $targetType->value
            : \App\Domain\Enums\ReportTargetType::fromOrDefault($targetType)->value;
    }
}
