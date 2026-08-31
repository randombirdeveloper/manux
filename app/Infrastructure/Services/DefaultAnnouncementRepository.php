<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\AnnouncementRepositoryInterface;
use App\Database\Connection;
use PDO;
use Throwable;

class DefaultAnnouncementRepository implements AnnouncementRepositoryInterface
{
    private Connection $connection;

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection ?? (app()->has(Connection::class) ? app(Connection::class) : new Connection());
        $this->ensureTable();
    }

    public function getAll(): array
    {
        try {
            $pdo = $this->connection->getPdo();
            $stmt = $pdo->query("SELECT * FROM announcements ORDER BY id DESC");
            if ($stmt === false) {
                return [];
            }
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }

    public function create(array $data): void
    {
        $title = trim((string)($data['title'] ?? ''));
        $content = trim((string)($data['content'] ?? ''));
        $type = trim((string)($data['type'] ?? 'info'));
        $audience = trim((string)($data['target_audience'] ?? 'all'));
        $dismissable = !empty($data['is_dismissable']) ? 1 : 0;
        $active = !empty($data['is_active']) ? 1 : 0;

        if ($title === '' || $content === '') {
            return;
        }

        try {
            $pdo = $this->connection->getPdo();
            $stmt = $pdo->prepare("INSERT INTO announcements (title, content, type, target_audience, is_dismissable, is_active, created_at) VALUES (:title, :content, :type, :audience, :dismissable, :active, :created)");
            if ($stmt !== false) {
                $stmt->execute([
                    'title' => $title,
                    'content' => $content,
                    'type' => $type,
                    'audience' => $audience,
                    'dismissable' => $dismissable,
                    'active' => $active,
                    'created' => date('Y-m-d H:i:s'),
                ]);
            }
        } catch (Throwable $e) {
            $title = '';
        }
    }

    public function delete(int $id): void
    {
        try {
            $pdo = $this->connection->getPdo();
            $stmt = $pdo->prepare("DELETE FROM announcements WHERE id = :id");
            if ($stmt !== false) {
                $stmt->execute(['id' => $id]);
            }
        } catch (Throwable $e) {
            $id = 0;
        }
    }

    public function updateStatus(int $id, bool $isActive): void
    {
        try {
            $pdo = $this->connection->getPdo();
            $stmt = $pdo->prepare("UPDATE announcements SET is_active = :active WHERE id = :id");
            if ($stmt !== false) {
                $stmt->execute([
                    'active' => $isActive ? 1 : 0,
                    'id' => $id,
                ]);
            }
        } catch (Throwable $e) {
            $id = 0;
        }
    }

    private function ensureTable(): void
    {
        try {
            $pdo = $this->connection->getPdo();
            $pdo->exec("CREATE TABLE IF NOT EXISTS announcements (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title VARCHAR(255) NOT NULL,
                content TEXT NOT NULL,
                type VARCHAR(32) DEFAULT 'info',
                target_audience VARCHAR(64) DEFAULT 'all',
                is_dismissable INTEGER DEFAULT 1,
                is_active INTEGER DEFAULT 1,
                start_date DATETIME DEFAULT NULL,
                end_date DATETIME DEFAULT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )");
        } catch (Throwable $e) {
            $tableCreated = false;
        }
    }
}
