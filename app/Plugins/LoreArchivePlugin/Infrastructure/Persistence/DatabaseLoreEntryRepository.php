<?php

declare(strict_types=1);

namespace App\Plugins\LoreArchivePlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Plugins\LoreArchivePlugin\Repositories\LoreEntryRepositoryInterface;
use PDO;

final class DatabaseLoreEntryRepository implements LoreEntryRepositoryInterface
{
    private PDO|MemoryPdo $pdo;

    public function __construct(PDO|MemoryPdo|null $pdo = null)
    {
        $this->pdo = $pdo ?? (Connection::getSharedInstance() ?? new Connection())->getPdo();
    }

    public function findEntryById(int $id, string $tenantId = 'default'): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM lore_entries WHERE id = :id AND tenant_id = :tenant_id LIMIT 1');
        $stmt->execute(['id' => $id, 'tenant_id' => $tenantId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function createEntry(array $data): int
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare('
            INSERT INTO lore_entries (tenant_id, user_id, media_id, type, title, content, status, current_revision_id, created_at, updated_at)
            VALUES (:tenant_id, :user_id, :media_id, :type, :title, :content, :status, :current_revision_id, :created_at, :updated_at)
        ');

        $stmt->execute([
            'tenant_id' => $data['tenant_id'] ?? 'default',
            'user_id' => (int)($data['user_id'] ?? 1),
            'media_id' => isset($data['media_id']) ? (int)$data['media_id'] : null,
            'type' => $data['type'] ?? 'lore',
            'title' => (string)($data['title'] ?? ''),
            'content' => (string)($data['content'] ?? ''),
            'status' => $data['status'] ?? 'proposal',
            'current_revision_id' => isset($data['current_revision_id']) ? (int)$data['current_revision_id'] : null,
            'created_at' => $data['created_at'] ?? $now,
            'updated_at' => $data['updated_at'] ?? $now,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function updateEntry(int $id, array $data, string $tenantId = 'default'): bool
    {
        $data['updated_at'] = date('Y-m-d H:i:s');
        $fields = [];
        $params = ['id' => $id, 'tenant_id' => $tenantId];

        foreach ($data as $key => $val) {
            $fields[] = "{$key} = :{$key}";
            $params[$key] = $val;
        }

        if ($fields === []) {
            return false;
        }

        $sql = 'UPDATE lore_entries SET ' . implode(', ', $fields) . ' WHERE id = :id AND tenant_id = :tenant_id';
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute($params);
    }

    public function createRevision(array $data): int
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare('
            INSERT INTO lore_revisions (tenant_id, entry_id, user_id, title, content, change_summary, status, moderator_user_id, reviewed_at, created_at)
            VALUES (:tenant_id, :entry_id, :user_id, :title, :content, :change_summary, :status, :moderator_user_id, :reviewed_at, :created_at)
        ');

        $stmt->execute([
            'tenant_id' => $data['tenant_id'] ?? 'default',
            'entry_id' => (int)($data['entry_id'] ?? 0),
            'user_id' => (int)($data['user_id'] ?? 1),
            'title' => (string)($data['title'] ?? ''),
            'content' => (string)($data['content'] ?? ''),
            'change_summary' => isset($data['change_summary']) ? (string)$data['change_summary'] : null,
            'status' => $data['status'] ?? 'pending',
            'moderator_user_id' => isset($data['moderator_user_id']) ? (int)$data['moderator_user_id'] : null,
            'reviewed_at' => $data['reviewed_at'] ?? null,
            'created_at' => $data['created_at'] ?? $now,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function findRevisionById(int $id, string $tenantId = 'default'): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM lore_revisions WHERE id = :id AND tenant_id = :tenant_id LIMIT 1');
        $stmt->execute(['id' => $id, 'tenant_id' => $tenantId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function getRevisions(int $entryId, string $tenantId = 'default'): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM lore_revisions WHERE entry_id = :entry_id AND tenant_id = :tenant_id ORDER BY id DESC');
        $stmt->execute(['entry_id' => $entryId, 'tenant_id' => $tenantId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function updateRevisionStatus(int $revisionId, string $status, ?int $moderatorUserId = null, string $tenantId = 'default'): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE lore_revisions 
            SET status = :status, moderator_user_id = :moderator_user_id, reviewed_at = :reviewed_at 
            WHERE id = :id AND tenant_id = :tenant_id
        ');

        return $stmt->execute([
            'id' => $revisionId,
            'tenant_id' => $tenantId,
            'status' => $status,
            'moderator_user_id' => $moderatorUserId,
            'reviewed_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
