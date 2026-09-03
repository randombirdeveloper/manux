<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Feed\FeedQueryPortInterface;
use App\Database\Connection;
use PDO;

final class DatabaseFeedQueryPort implements FeedQueryPortInterface
{
    public function __construct(private Connection $connection)
    {
    }

    public function getRecentThreads(int $limit = 20): array
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare('SELECT t.id, t.title, t.slug, t.created_at, t.updated_at, u.username as author, c.name as category_name, c.slug as category_slug FROM threads t LEFT JOIN users u ON t.user_id = u.id LEFT JOIN categories c ON t.category_id = c.id ORDER BY t.created_at DESC LIMIT :limit');
        $stmt->bindValue(':limit', max(1, min($limit, 100)), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCategoryThreads(string $categorySlug, int $limit = 20): array
    {
        $pdo = $this->connection->getPdo();
        $catStmt = $pdo->prepare('SELECT id, name, slug FROM categories WHERE slug = :slug LIMIT 1');
        $catStmt->execute([':slug' => $categorySlug]);
        $category = $catStmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($category)) {
            return [];
        }

        $stmt = $pdo->prepare('SELECT t.id, t.title, t.slug, t.created_at, t.updated_at, u.username as author, :cat_name as category_name, :cat_slug as category_slug FROM threads t LEFT JOIN users u ON t.user_id = u.id WHERE t.category_id = :cat_id ORDER BY t.created_at DESC LIMIT :limit');
        $stmt->bindValue(':cat_name', (string)$category['name'], PDO::PARAM_STR);
        $stmt->bindValue(':cat_slug', (string)$category['slug'], PDO::PARAM_STR);
        $stmt->bindValue(':cat_id', (int)$category['id'], PDO::PARAM_INT);
        $stmt->bindValue(':limit', max(1, min($limit, 100)), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getThreadReplies(int $threadId, int $limit = 50): array
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare('SELECT p.id, p.thread_id, p.content, p.created_at, p.updated_at, u.username as author, t.title as thread_title FROM posts p LEFT JOIN users u ON p.user_id = u.id LEFT JOIN threads t ON p.thread_id = t.id WHERE p.thread_id = :thread_id ORDER BY p.created_at ASC LIMIT :limit');
        $stmt->bindValue(':thread_id', $threadId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', max(1, min($limit, 100)), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
