<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Plugins\BlogPlugin\Domain\Entities\BlogComment;
use App\Plugins\BlogPlugin\Domain\Enums\BlogCommentStatus;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogCommentRepositoryInterface;
use PDO;

class PdoBlogCommentRepository implements BlogCommentRepositoryInterface
{
    private PDO|MemoryPdo $pdo;

    public function __construct(?Connection $connection = null, PDO|MemoryPdo|null $pdo = null)
    {
        if ($pdo !== null) {
            $this->pdo = $pdo;
        } elseif ($connection !== null) {
            $this->pdo = $connection->getPdo();
        } elseif (function_exists('app') && app()->has(Connection::class)) {
            $this->pdo = app(Connection::class)->getPdo();
        } else {
            $this->pdo = (new Connection())->getPdo();
        }
    }

    public function findById(int $id): ?BlogComment
    {
        $stmt = $this->pdo->prepare('SELECT * FROM blog_comments WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function getTreeByPostId(int $postId, string $tenantId = 'default', bool $onlyApproved = true): array
    {
        $where = ['post_id = :post_id', 'tenant_id = :tenant_id'];
        $params = ['post_id' => $postId, 'tenant_id' => $tenantId];

        if ($onlyApproved) {
            $where[] = 'status = :status';
            $params['status'] = BlogCommentStatus::APPROVED->value;
        }

        $whereSql = implode(' AND ', $where);
        $stmt = $this->pdo->prepare("SELECT * FROM blog_comments WHERE {$whereSql} ORDER BY created_at ASC");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $indexed = [];
        foreach ($rows as $row) {
            $comment = $this->hydrate($row);
            $indexed[$comment->getId()] = $comment;
        }

        $tree = [];
        foreach ($indexed as $comment) {
            $parentId = $comment->getParentId();
            if ($parentId !== null && isset($indexed[$parentId])) {
                $indexed[$parentId]->addReply($comment);
            } else {
                $tree[] = $comment;
            }
        }

        return $tree;
    }

    public function save(BlogComment $comment): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO blog_comments (
            tenant_id, post_id, parent_id, user_id, guest_name, guest_email,
            content, status, ip_address, user_agent, created_at, updated_at
        ) VALUES (
            :tenant_id, :post_id, :parent_id, :user_id, :guest_name, :guest_email,
            :content, :status, :ip_address, :user_agent, :created_at, :updated_at
        )');

        $stmt->execute([
            'tenant_id' => $comment->getTenantId(),
            'post_id' => $comment->getPostId(),
            'parent_id' => $comment->getParentId(),
            'user_id' => $comment->getUserId(),
            'guest_name' => $comment->getGuestName(),
            'guest_email' => $comment->getGuestEmail(),
            'content' => $comment->getContent(),
            'status' => $comment->getStatus()->value,
            'ip_address' => $comment->getIpAddress(),
            'user_agent' => $comment->getUserAgent(),
            'created_at' => $comment->getCreatedAt(),
            'updated_at' => $comment->getUpdatedAt(),
        ]);

        $id = (int)$this->pdo->lastInsertId();
        $comment->setId($id);
        return $id;
    }

    public function update(BlogComment $comment): bool
    {
        if ($comment->getId() === null) {
            return false;
        }

        $stmt = $this->pdo->prepare('UPDATE blog_comments SET
            tenant_id = :tenant_id,
            post_id = :post_id,
            parent_id = :parent_id,
            user_id = :user_id,
            guest_name = :guest_name,
            guest_email = :guest_email,
            content = :content,
            status = :status,
            updated_at = :updated_at
            WHERE id = :id');

        return $stmt->execute([
            'id' => $comment->getId(),
            'tenant_id' => $comment->getTenantId(),
            'post_id' => $comment->getPostId(),
            'parent_id' => $comment->getParentId(),
            'user_id' => $comment->getUserId(),
            'guest_name' => $comment->getGuestName(),
            'guest_email' => $comment->getGuestEmail(),
            'content' => $comment->getContent(),
            'status' => $comment->getStatus()->value,
            'updated_at' => $comment->getUpdatedAt(),
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM blog_comments WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    public function countByPostId(int $postId, bool $onlyApproved = true): int
    {
        $sql = 'SELECT COUNT(*) FROM blog_comments WHERE post_id = :post_id';
        $params = ['post_id' => $postId];

        if ($onlyApproved) {
            $sql .= ' AND status = :status';
            $params['status'] = BlogCommentStatus::APPROVED->value;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int)$stmt->fetchColumn();
    }

    public function paginate(string $tenantId = 'default', int $page = 1, int $perPage = 20, array $filters = []): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        $params = ['tenant_id' => $tenantId];
        $where = ['c.tenant_id = :tenant_id'];

        if (!empty($filters['status'])) {
            $where[] = 'c.status = :status';
            $params['status'] = $filters['status'];
        }

        if (!empty($filters['post_id'])) {
            $where[] = 'c.post_id = :post_id';
            $params['post_id'] = (int)$filters['post_id'];
        }

        $whereSql = implode(' AND ', $where);
        $sql = "SELECT c.*, p.slug as post_slug
                FROM blog_comments c
                LEFT JOIN blog_posts p ON p.id = c.post_id
                WHERE {$whereSql}
                ORDER BY c.created_at DESC
                LIMIT {$perPage} OFFSET {$offset}";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $results = [];
        foreach ($rows as $row) {
            $results[] = $this->hydrate($row);
        }

        return $results;
    }

    private function hydrate(array $row): BlogComment
    {
        return new BlogComment(
            (int)$row['id'],
            (string)$row['tenant_id'],
            (int)$row['post_id'],
            isset($row['parent_id']) && $row['parent_id'] !== null ? (int)$row['parent_id'] : null,
            isset($row['user_id']) && $row['user_id'] !== null ? (int)$row['user_id'] : null,
            isset($row['guest_name']) ? (string)$row['guest_name'] : null,
            isset($row['guest_email']) ? (string)$row['guest_email'] : null,
            (string)$row['content'],
            BlogCommentStatus::from((string)$row['status']),
            isset($row['ip_address']) ? (string)$row['ip_address'] : null,
            isset($row['user_agent']) ? (string)$row['user_agent'] : null,
            (string)$row['created_at'],
            (string)$row['updated_at']
        );
    }
}
