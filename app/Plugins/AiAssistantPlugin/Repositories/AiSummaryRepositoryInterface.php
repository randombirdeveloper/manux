<?php

declare(strict_types=1);

namespace App\Plugins\AiAssistantPlugin\Repositories;

use App\Modules\Forum\Application\Port\AiSummaryPortInterface;
use App\Plugins\AiAssistantPlugin\Entities\AiSummary;

interface AiSummaryRepositoryInterface extends AiSummaryPortInterface
{
    public function findByThreadId(int $threadId): ?AiSummary;

    public function save(AiSummary $summary): void;
}
