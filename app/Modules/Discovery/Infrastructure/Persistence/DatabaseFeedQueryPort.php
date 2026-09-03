<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Infrastructure\Persistence;

use App\Database\Connection;
use App\Modules\Discovery\Application\Port\FeedQueryPortInterface;
use PDO;

class DatabaseFeedQueryPort implements FeedQueryPortInterface
{
    public function __construct(private Connection $connection)
    {
    }

    public function getRecentThreads(int $limit = 20): array
    {
        $pdo = $this->connection->getPdo();
        $safeLimit = max(1, min($limit, 100));

        $sql = 'SELECT t.id, t.title, t.slug, t.created_at, t.updated_at, c.name as category_name, c.slug as category_slug, u.username as author_name, (SELECT p.content FROM posts p WHERE p.thread_id = t.id ORDER BY p.id ASC LIMIT 1) as first_post_content FROM threads t JOIN categories c ON t.category_id = c.id JOIN users u ON t.user_id = u.id ORDER BY t.created_at DESC LIMIT :limit';
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':limit', $safeLimit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCategoryThreads(string $categorySlug, int $limit = 20): array
    {
        $pdo = $this->connection->getPdo();
        $safeLimit = max(1, min($limit, 100));

        $sql = 'SELECT t.id, t.title, t.slug, t.created_at, t.updated_at, c.name as category_name, c.slug as category_slug, u.username as author_name, (SELECT p.content FROM posts p WHERE p.thread_id = t.id ORDER BY p.id ASC LIMIT 1) as first_post_content FROM threads t JOIN categories c ON t.category_id = c.id JOIN users u ON t.user_id = u.id WHERE c.slug = :slug ORDER BY t.created_at DESC LIMIT :limit';
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':slug', $categorySlug);
        $stmt->bindValue(':limit', $safeLimit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getThreadReplies(int $threadId, int $limit = 50): array
    {
        $pdo = $this->connection->getPdo();
        $safeLimit = max(1, min($limit, 100));

        $sql = 'SELECT p.id, p.content, p.created_at, p.updated_at, u.username as author_name, t.title as thread_title, t.slug as thread_slug FROM posts p JOIN users u ON p.user_id = u.id JOIN threads t ON p.thread_id = t.id WHERE p.thread_id = :thread_id ORDER BY p.created_at ASC LIMIT :limit';
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':thread_id', $threadId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $safeLimit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
