<?php

declare(strict_types=1);

namespace App\Plugins\MiniReviewPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Plugins\MiniReviewPlugin\Repositories\MiniReviewRepositoryInterface;
use PDO;

final class DatabaseMiniReviewRepository implements MiniReviewRepositoryInterface
{
    private PDO|MemoryPdo $pdo;

    public function __construct(PDO|MemoryPdo|null $pdo = null)
    {
        $this->pdo = $pdo ?? (Connection::getSharedInstance() ?? new Connection())->getPdo();
    }

    public function findById(int $id, string $tenantId = 'default'): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM mini_reviews WHERE id = :id AND tenant_id = :tenant_id LIMIT 1');
        $stmt->execute(['id' => $id, 'tenant_id' => $tenantId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function createReview(array $data): int
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare('
            INSERT INTO mini_reviews (
                tenant_id, user_id, media_id, media_title, score,
                summary, pros_json, cons_json, spoiler_episode,
                created_at, updated_at
            ) VALUES (
                :tenant_id, :user_id, :media_id, :media_title, :score,
                :summary, :pros_json, :cons_json, :spoiler_episode,
                :created_at, :updated_at
            )
        ');

        $stmt->execute([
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

        return (int)$this->pdo->lastInsertId();
    }

    public function updateReview(int $id, array $data, string $tenantId = 'default'): bool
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

        $sql = 'UPDATE mini_reviews SET ' . implode(', ', $fields) . ' WHERE id = :id AND tenant_id = :tenant_id';
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute($params);
    }

    public function deleteReview(int $id, string $tenantId = 'default'): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM mini_reviews WHERE id = :id AND tenant_id = :tenant_id');
        return $stmt->execute(['id' => $id, 'tenant_id' => $tenantId]);
    }
}
