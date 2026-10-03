<?php

declare(strict_types=1);

namespace App\Plugins\VersusPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Plugins\VersusPlugin\Repositories\VersusMatchRepositoryInterface;
use PDO;

final class DatabaseVersusMatchRepository implements VersusMatchRepositoryInterface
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

    public function findById(int $id, string $tenantId = 'default'): ?array
    {
        $row = (new QueryBuilder($this->connection))
            ->table('versus_matches')
            ->where('id', '=', $id)
            ->where('tenant_id', '=', $tenantId)
            ->first();

        return is_array($row) ? $row : null;
    }

    public function createMatch(array $data): int
    {
        $now = date('Y-m-d H:i:s');
        $id = (new QueryBuilder($this->connection))
            ->table('versus_matches')
            ->insertGetId([
                'tenant_id' => $data['tenant_id'] ?? 'default',
                'thread_id' => isset($data['thread_id']) ? (int)$data['thread_id'] : null,
                'title' => (string)($data['title'] ?? ''),
                'char1_name' => (string)($data['char1_name'] ?? ''),
                'char1_form' => isset($data['char1_form']) ? (string)$data['char1_form'] : null,
                'char1_image' => isset($data['char1_image']) ? (string)$data['char1_image'] : null,
                'char2_name' => (string)($data['char2_name'] ?? ''),
                'char2_form' => isset($data['char2_form']) ? (string)$data['char2_form'] : null,
                'char2_image' => isset($data['char2_image']) ? (string)$data['char2_image'] : null,
                'conditions' => isset($data['conditions']) ? (string)$data['conditions'] : null,
                'stats_json' => (string)($data['stats_json'] ?? '{}'),
                'char1_votes' => 0,
                'char2_votes' => 0,
                'status' => (string)($data['status'] ?? 'active'),
                'winner' => null,
                'created_at' => $data['created_at'] ?? $now,
                'updated_at' => $data['updated_at'] ?? $now,
            ]);

        return (int)$id;
    }

    public function updateMatch(int $id, array $data, string $tenantId = 'default'): bool
    {
        unset($data['id'], $data['tenant_id']);
        if (empty($data)) {
            return false;
        }
        $data['updated_at'] = date('Y-m-d H:i:s');

        return (new QueryBuilder($this->connection))
            ->table('versus_matches')
            ->where('id', '=', $id)
            ->where('tenant_id', '=', $tenantId)
            ->update($data) >= 0;
    }

    public function vote(int $matchId, int $userId, int $choice): bool
    {
        $now = date('Y-m-d H:i:s');
        try {
            $inserted = (new QueryBuilder($this->connection))
                ->table('versus_votes')
                ->insert([
                    'tenant_id' => 'default',
                    'match_id' => $matchId,
                    'user_id' => $userId,
                    'choice' => $choice,
                    'created_at' => $now,
                ]);

            if ($inserted) {
                $column = $choice === 1 ? 'char1_votes' : 'char2_votes';
                (new QueryBuilder($this->connection))
                    ->table('versus_matches')
                    ->where('id', '=', $matchId)
                    ->increment($column, 1);
                return true;
            }
        } catch (\Throwable) {
            return false;
        }

        return false;
    }

    public function getUserVote(int $matchId, int $userId): ?int
    {
        $row = (new QueryBuilder($this->connection))
            ->table('versus_votes')
            ->select('choice')
            ->where('match_id', '=', $matchId)
            ->where('user_id', '=', $userId)
            ->first();

        return is_array($row) && isset($row['choice']) ? (int)$row['choice'] : null;
    }
}
