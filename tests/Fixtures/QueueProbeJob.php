<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use App\Queue\Job;

final class QueueProbeJob extends Job
{
    public static int $handled = 0;

    public function handle(): void
    {
        self::$handled++;
    }
}
