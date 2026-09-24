<?php

declare(strict_types=1);

namespace App\Plugins\Contracts;

interface ScheduledTaskContributorInterface
{
    public function getScheduledTasks(): array;
}
