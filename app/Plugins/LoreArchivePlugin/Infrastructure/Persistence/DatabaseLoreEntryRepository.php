<?php

declare(strict_types=1);

namespace App\Plugins\LoreArchivePlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Plugins\LoreArchivePlugin\Repositories\LoreEntryRepositoryInterface;
use PDO;

final class DatabaseLoreEntryRepository implements LoreEntryRepositoryInterface
{
    private Connection $connection;

    public function __construct(Connection|PDO|MemoryPdo|null $source = null)
    {
        if ($source instanceof Connection) {
            $this->connection = $source;
        } elseif ($source instanceof PDO || $source instanceof MemoryPdo) {
            $this->connection = new Connection($source);
        } else {
            $this->connection = Connection::getSharedInstance() ?? new Connection();
        }
    }

    public function findEntryById(int $id, string $tenantId = 'default'): ?array
    {
        $row = (new QueryBuilder($this->connection))
            ->table('lore_entries')
            ->where('id', '=', $id)
            ->where('tenant_id', '=', $tenantId)
            ->first();

        return is_array($row) ? $row : null;
    }

    public function createEntry(array $data): int
    {
        $now = date('Y-m-d H:i:s');
        $id = (new QueryBuilder($this->connection))
            ->table('lore_entries')
            ->insertGetId([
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

        return (int)$id;
    }

    public function updateEntry(int $id, array $data, string $tenantId = 'default'): bool
    {
        unset($data['id'], $data['tenant_id']);
        if (empty($data)) {
            return false;
        }
        $data['updated_at'] = date('Y-m-d H:i:s');

        return (new QueryBuilder($this->connection))
            ->table('lore_entries')
            ->where('id', '=', $id)
            ->where('tenant_id', '=', $tenantId)
            ->update($data) >= 0;
    }

    public function createRevision(array $data): int
    {
        $now = date('Y-m-d H:i:s');
        $id = (new QueryBuilder($this->connection))
            ->table('lore_revisions')
            ->insertGetId([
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

        return (int)$id;
    }

    public function findRevisionById(int $id, string $tenantId = 'default'): ?array
    {
        $row = (new QueryBuilder($this->connection))
            ->table('lore_revisions')
            ->where('id', '=', $id)
            ->where('tenant_id', '=', $tenantId)
            ->first();

        return is_array($row) ? $row : null;
    }

    public function getRevisions(int $entryId, string $tenantId = 'default'): array
    {
        $rows = (new QueryBuilder($this->connection))
            ->table('lore_revisions')
            ->where('entry_id', '=', $entryId)
            ->where('tenant_id', '=', $tenantId)
            ->orderBy('id', 'desc')
            ->get();

        return is_array($rows) ? $rows : [];
    }

    public function updateRevisionStatus(int $revisionId, string $status, ?int $moderatorUserId = null, string $tenantId = 'default'): bool
    {
        return (new QueryBuilder($this->connection))
            ->table('lore_revisions')
            ->where('id', '=', $revisionId)
            ->where('tenant_id', '=', $tenantId)
            ->update([
                'status' => $status,
                'moderator_user_id' => $moderatorUserId,
                'reviewed_at' => date('Y-m-d H:i:s'),
            ]) >= 0;
    }
}
