<?php

declare(strict_types=1);

namespace App\Plugins\AiAssistantPlugin\Repositories;

use App\Application\Contracts\EntityStoreInterface;
use App\Plugins\AiAssistantPlugin\Entities\AiSummary;

final class DatabaseAiSummaryRepository implements AiSummaryRepositoryInterface
{
    private EntityStoreInterface $entityStore;

    public function __construct(?EntityStoreInterface $entityStore = null)
    {
        if ($entityStore !== null) {
            $this->entityStore = $entityStore;
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->entityStore = app(EntityStoreInterface::class);
        } else {
            $this->entityStore = new \App\Infrastructure\Persistence\NullEntityStore();
        }
    }

    public function findByThreadId(int $threadId): ?AiSummary
    {
        $records = $this->entityStore->findBy(
            AiSummary::class,
            ['thread_id' => $threadId],
            ['id' => 'DESC'],
            1
        );

        return $records[0] ?? null;
    }

    public function save(AiSummary $summary): void
    {
        $existing = $this->findByThreadId($summary->thread_id);
        if ($existing instanceof AiSummary) {
            $summary->id = $existing->id;
            $summary->created_at = $existing->created_at;
        }

        $this->entityStore->save($summary);
    }
}
