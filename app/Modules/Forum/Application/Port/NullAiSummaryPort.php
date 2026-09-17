<?php

declare(strict_types=1);

namespace App\Modules\Forum\Application\Port;

final class NullAiSummaryPort implements AiSummaryPortInterface
{
    public function findByThreadId(int $threadId): ?object
    {
        return null;
    }
}
