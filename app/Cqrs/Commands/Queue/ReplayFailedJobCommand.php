<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Queue;

use App\Shared\Application\Bus\CommandInterface;

final class ReplayFailedJobCommand implements CommandInterface
{
    public function __construct(
        public int $failedJobId,
        public int $adminUserId = 0
    ) {
    }
}
