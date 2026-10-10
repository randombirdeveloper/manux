<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\Query\QueryBuilder;

final class DatabaseModerationRepository
{
    private Connection $connection;

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection ?? new Connection();
    }

    public function quarantineContent(int $verdictId, string $contentType, int $contentId, string $contentSnapshot, string $tenantId): int
    {
        return (int)(new QueryBuilder($this->connection))->table('moderation_quarantine')->insertGetId([
            'tenant_id' => $tenantId,
            'verdict_id' => $verdictId,
            'content_type' => $contentType,
            'content_id' => $contentId,
            'original_text' => $contentSnapshot,
            'status' => 'pending',
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function getPendingQuarantine(string $tenantId): array
    {
        return (new QueryBuilder($this->connection))
            ->table('moderation_quarantine', 'q')
            ->leftJoin('moderation_verdicts', 'v.id', '=', 'q.verdict_id', 'v')
            ->select('q.*', 'v.confidence_score', 'v.matched_rules')
            ->where('q.tenant_id', $tenantId)
            ->where('q.status', 'pending')
            ->orderBy('q.created_at', 'DESC')
            ->get();
    }

    public function resolveQuarantine(int $quarantineId, string $resolution, int $moderatorId, string $tenantId): bool
    {
        $affected = (new QueryBuilder($this->connection))
            ->table('moderation_quarantine')
            ->where('id', $quarantineId)
            ->where('tenant_id', $tenantId)
            ->update([
                'status' => $resolution,
                'resolved_by' => $moderatorId,
                'resolved_at' => date('Y-m-d H:i:s'),
            ]);

        return $affected > 0;
    }

    public function isContentQuarantined(string $contentType, int $contentId, string $tenantId = 'default'): bool
    {
        $res = (new QueryBuilder($this->connection))
            ->table('moderation_quarantine')
            ->where('tenant_id', $tenantId)
            ->where('content_type', $contentType)
            ->where('content_id', $contentId)
            ->where('status', 'pending')
            ->first();

        return $res !== null;
    }

    public function getQuarantineByContent(string $contentType, int $contentId, string $tenantId = 'default'): ?array
    {
        return (new QueryBuilder($this->connection))
            ->table('moderation_quarantine')
            ->where('tenant_id', $tenantId)
            ->where('content_type', $contentType)
            ->where('content_id', $contentId)
            ->where('status', 'pending')
            ->first();
    }

    public function recordFeedback(int $verdictId, string $feedback, ?string $notes, int $moderatorId, string $tenantId): bool
    {
        $affected = (new QueryBuilder($this->connection))
            ->table('moderation_verdicts')
            ->where('id', $verdictId)
            ->where('tenant_id', $tenantId)
            ->update([
                'moderator_feedback' => $feedback,
                'moderator_feedback_notes' => $notes,
            ]);

        return $affected > 0;
    }

    public function createAppeal(int $userId, string $targetType, int $targetId, string $reason, ?int $verdictId, string $tenantId): array
    {
        $now = date('Y-m-d H:i:s');
        $id = (new QueryBuilder($this->connection))->table('moderation_appeals')->insertGetId([
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'verdict_id' => $verdictId,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'reason' => $reason,
            'status' => 'pending',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [
            'id' => $id,
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'verdict_id' => $verdictId,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'reason' => $reason,
            'status' => 'pending',
            'created_at' => $now,
        ];
    }

    public function getUserAppeals(int $userId, string $tenantId): array
    {
        return (new QueryBuilder($this->connection))
            ->table('moderation_appeals')
            ->where('user_id', $userId)
            ->where('tenant_id', $tenantId)
            ->orderBy('created_at', 'DESC')
            ->get();
    }

    public function getPendingAppeals(string $tenantId): array
    {
        return (new QueryBuilder($this->connection))
            ->table('moderation_appeals')
            ->where('tenant_id', $tenantId)
            ->where('status', 'pending')
            ->orderBy('created_at', 'ASC')
            ->get();
    }

    public function reviewAppeal(int $appealId, string $decision, ?string $notes, int $moderatorId, string $tenantId): bool
    {
        $now = date('Y-m-d H:i:s');
        $affected = (new QueryBuilder($this->connection))
            ->table('moderation_appeals')
            ->where('id', $appealId)
            ->where('tenant_id', $tenantId)
            ->update([
                'status' => $decision,
                'reviewer_id' => $moderatorId,
                'reviewer_notes' => $notes,
                'resolved_at' => $now,
                'updated_at' => $now,
            ]);

        return $affected > 0;
    }

    public function recordVerdict(string $tenantId, string $contentType, int $contentId, int $userId, string $verdict, float $confidenceScore, string $matchedRules, ?string $actionTaken): int
    {
        $now = date('Y-m-d H:i:s');
        return (int)(new QueryBuilder($this->connection))->table('moderation_verdicts')->insertGetId([
            'tenant_id' => $tenantId,
            'content_type' => $contentType,
            'content_id' => $contentId,
            'user_id' => $userId,
            'verdict' => $verdict,
            'confidence_score' => $confidenceScore,
            'matched_rules' => $matchedRules,
            'action_taken' => $actionTaken,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
