<?php

declare(strict_types=1);

namespace App\Plugins\AiAssistantPlugin\Repositories;

use App\Plugins\AiAssistantPlugin\Entities\AiSummary;

interface AiSummaryRepositoryInterface
{
    public function findByThreadId(int $threadId): ?AiSummary;

    public function save(AiSummary $summary): void;
}
