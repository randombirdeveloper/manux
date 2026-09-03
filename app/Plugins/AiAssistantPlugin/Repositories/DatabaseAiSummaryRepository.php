<?php

declare(strict_types=1);

namespace App\Plugins\AiAssistantPlugin\Repositories;

use App\Database\Connection;
use App\Plugins\AiAssistantPlugin\Entities\AiSummary;

final class DatabaseAiSummaryRepository implements AiSummaryRepositoryInterface
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function findByThreadId(int $threadId): ?AiSummary
    {
        $statement = $this->connection->getPdo()->prepare('SELECT * FROM ai_summaries WHERE thread_id = :thread_id ORDER BY id DESC LIMIT 1');
        if ($statement === false) {
            return null;
        }
        $statement->execute(['thread_id' => $threadId]);
        $row = $statement->fetch();
        return is_array($row) ? $this->hydrate($row) : null;
    }

    public function save(AiSummary $summary): void
    {
        $existing = $this->findByThreadId($summary->thread_id);
        if ($existing instanceof AiSummary) {
            $statement = $this->connection->getPdo()->prepare('UPDATE ai_summaries SET requested_by = :requested_by, provider = :provider, model = :model, summary = :summary, updated_at = :updated_at WHERE thread_id = :thread_id');
        } else {
            $statement = $this->connection->getPdo()->prepare('INSERT INTO ai_summaries (thread_id, requested_by, provider, model, summary, created_at, updated_at) VALUES (:thread_id, :requested_by, :provider, :model, :summary, :created_at, :updated_at)');
        }
        if ($statement === false) {
            return;
        }
        $params = [
            'thread_id' => $summary->thread_id,
            'requested_by' => $summary->requested_by,
            'provider' => $summary->provider,
            'model' => $summary->model,
            'summary' => $summary->summary,
            'updated_at' => $summary->updated_at,
        ];
        if (!$existing instanceof AiSummary) {
            $params['created_at'] = $summary->created_at;
        }
        $statement->execute($params);
        if (!$existing instanceof AiSummary) {
            $summary->id = (int)$this->connection->getPdo()->lastInsertId();
        }
    }

    private function hydrate(array $row): AiSummary
    {
        $summary = new AiSummary();
        $summary->id = (int)$row['id'];
        $summary->thread_id = (int)$row['thread_id'];
        $summary->requested_by = (int)$row['requested_by'];
        $summary->provider = (string)$row['provider'];
        $summary->model = (string)$row['model'];
        $summary->summary = (string)$row['summary'];
        $summary->created_at = (string)$row['created_at'];
        $summary->updated_at = (string)$row['updated_at'];
        return $summary;
    }
}
