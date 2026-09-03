<?php

declare(strict_types=1);

namespace App\Application\Admin\Moderation;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Report;

final class ModerationCommandService
{
    public function __construct(
        private readonly EntityStoreInterface $entities
    ) {}

    public function resolve(int $id): bool
    {
        return $this->entities->transactional(function () use ($id): bool {
            $report = $this->entities->find(Report::class, $id);
            if (!$report instanceof Report) {
                return false;
            }

            $report->status = 'resolved';
            $this->entities->persist($report);
            $this->entities->flush();
            return true;
        });
    }

    public function dismiss(int $id): bool
    {
        return $this->entities->transactional(function () use ($id): bool {
            $report = $this->entities->find(Report::class, $id);
            if (!$report instanceof Report) {
                return false;
            }

            $report->status = 'dismissed';
            $this->entities->persist($report);
            $this->entities->flush();
            return true;
        });
    }
}
