<?php

declare(strict_types=1);

namespace App\Modules\Forum\Application\Port;

interface AiSummaryPortInterface
{
    public function findByThreadId(int $threadId): ?object;
}
