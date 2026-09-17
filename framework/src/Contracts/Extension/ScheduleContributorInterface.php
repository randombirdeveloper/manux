<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

interface ScheduleContributorInterface
{
    public function schedules(): array;
}
