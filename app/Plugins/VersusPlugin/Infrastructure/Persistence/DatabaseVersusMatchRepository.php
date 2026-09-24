<?php

declare(strict_types=1);

namespace App\Plugins\VersusPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Plugins\VersusPlugin\Repositories\VersusMatchRepositoryInterface;
use PDO;

final class DatabaseVersusMatchRepository implements VersusMatchRepositoryInterface
{
    private PDO|MemoryPdo $pdo;

    public function __construct(PDO|MemoryPdo|null $pdo = null)
    {
        $this->pdo = $pdo ?? (Connection::getSharedInstance() ?? new Connection())->getPdo();
    }

    public function findById(int $id, string $tenantId = 'default'): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM versus_matches WHERE id = :id AND tenant_id = :tenant_id LIMIT 1');
        $stmt->execute(['id' => $id, 'tenant_id' => $tenantId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function createMatch(array $data): int
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare('
            INSERT INTO versus_matches (
                tenant_id, thread_id, title, char1_name, char1_form, char1_image,
                char2_name, char2_form, char2_image, conditions, stats_json,
                char1_votes, char2_votes, status, winner, created_at, updated_at
            ) VALUES (
                :tenant_id, :thread_id, :title, :char1_name, :char1_form, :char1_image,
                :char2_name, :char2_form, :char2_image, :conditions, :stats_json,
                0, 0, :status, NULL, :created_at, :updated_at
            )
        ');

        $stmt->execute([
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
            'status' => (string)($data['status'] ?? 'active'),
            'created_at' => $data['created_at'] ?? $now,
            'updated_at' => $data['updated_at'] ?? $now,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function updateMatch(int $id, array $data, string $tenantId = 'default'): bool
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

        $sql = 'UPDATE versus_matches SET ' . implode(', ', $fields) . ' WHERE id = :id AND tenant_id = :tenant_id';
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute($params);
    }

    public function vote(int $matchId, int $userId, int $choice): bool
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare('
            INSERT INTO versus_votes (tenant_id, match_id, user_id, choice, created_at)
            VALUES (\'default\', :match_id, :user_id, :choice, :created_at)
        ');

        try {
            $inserted = $stmt->execute([
                'match_id' => $matchId,
                'user_id' => $userId,
                'choice' => $choice,
                'created_at' => $now,
            ]);

            if ($inserted) {
                $column = $choice === 1 ? 'char1_votes' : 'char2_votes';
                $this->pdo->exec("UPDATE versus_matches SET {$column} = {$column} + 1 WHERE id = {$matchId}");
                return true;
            }
        } catch (\Throwable) {
            return false;
        }

        return false;
    }

    public function getUserVote(int $matchId, int $userId): ?int
    {
        $stmt = $this->pdo->prepare('SELECT choice FROM versus_votes WHERE match_id = :match_id AND user_id = :user_id LIMIT 1');
        $stmt->execute([
            'match_id' => $matchId,
            'user_id' => $userId,
        ]);

        $res = $stmt->fetchColumn();
        return $res !== false ? (int)$res : null;
    }
}
