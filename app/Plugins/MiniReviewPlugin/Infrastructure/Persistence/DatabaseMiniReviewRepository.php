<?php

declare(strict_types=1);

namespace App\Plugins\MiniReviewPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Plugins\MiniReviewPlugin\Repositories\MiniReviewRepositoryInterface;
use PDO;

final class DatabaseMiniReviewRepository implements MiniReviewRepositoryInterface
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
            ->table('mini_reviews')
            ->where('id', '=', $id)
            ->where('tenant_id', '=', $tenantId)
            ->first();

        return is_array($row) ? $row : null;
    }

    public function createReview(array $data): int
    {
        $now = date('Y-m-d H:i:s');
        $id = (new QueryBuilder($this->connection))
            ->table('mini_reviews')
            ->insertGetId([
                'tenant_id' => $data['tenant_id'] ?? 'default',
                'user_id' => (int)($data['user_id'] ?? 1),
                'media_id' => isset($data['media_id']) ? (int)$data['media_id'] : null,
                'media_title' => (string)($data['media_title'] ?? ''),
                'score' => (float)($data['score'] ?? 10.0),
                'summary' => (string)($data['summary'] ?? ''),
                'pros_json' => (string)($data['pros_json'] ?? '[]'),
                'cons_json' => (string)($data['cons_json'] ?? '[]'),
                'spoiler_episode' => isset($data['spoiler_episode']) ? (float)$data['spoiler_episode'] : null,
                'created_at' => $data['created_at'] ?? $now,
                'updated_at' => $data['updated_at'] ?? $now,
            ]);

        return (int)$id;
    }

    public function updateReview(int $id, array $data, string $tenantId = 'default'): bool
    {
        unset($data['id'], $data['tenant_id']);
        if (empty($data)) {
            return false;
        }
        $data['updated_at'] = date('Y-m-d H:i:s');

        return (new QueryBuilder($this->connection))
            ->table('mini_reviews')
            ->where('id', '=', $id)
            ->where('tenant_id', '=', $tenantId)
            ->update($data) >= 0;
    }

    public function deleteReview(int $id, string $tenantId = 'default'): bool
    {
        return (new QueryBuilder($this->connection))
            ->table('mini_reviews')
            ->where('id', '=', $id)
            ->where('tenant_id', '=', $tenantId)
            ->delete() >= 0;
    }
}
