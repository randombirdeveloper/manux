<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Plugins\BlogPlugin\Domain\Entities\BlogComment;
use App\Plugins\BlogPlugin\Domain\Enums\BlogCommentStatus;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogCommentRepositoryInterface;
use PDO;

class PdoBlogCommentRepository implements BlogCommentRepositoryInterface
{
    private Connection|PDO|MemoryPdo $connection;

    public function __construct(?Connection $connection = null, PDO|MemoryPdo|null $pdo = null)
    {
        if ($pdo !== null) {
            $this->connection = $pdo;
        } elseif ($connection !== null) {
            $this->connection = $connection;
        } elseif (function_exists('app') && app()->has(Connection::class)) {
            $this->connection = app(Connection::class);
        } else {
            $this->connection = new Connection();
        }
    }

    public function findById(int $id): ?BlogComment
    {
        $row = (new QueryBuilder($this->connection))
            ->table('blog_comments')
            ->where('id', $id)
            ->first();

        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function getTreeByPostId(int $postId, string $tenantId = 'default', bool $onlyApproved = true): array
    {
        $qb = (new QueryBuilder($this->connection))
            ->table('blog_comments')
            ->where('post_id', $postId)
            ->where('tenant_id', $tenantId);

        if ($onlyApproved) {
            $qb->where('status', BlogCommentStatus::APPROVED->value);
        }

        $rows = $qb->orderBy('created_at', 'ASC')->get();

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
        $id = (new QueryBuilder($this->connection))
            ->table('blog_comments')
            ->insertGetId([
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
                'is_anonymous' => $comment->isAnonymous() ? 1 : 0,
                'created_at' => $comment->getCreatedAt(),
                'updated_at' => $comment->getUpdatedAt(),
            ]);

        $intId = (int)$id;
        $comment->setId($intId);
        return $intId;
    }

    public function update(BlogComment $comment): bool
    {
        if ($comment->getId() === null) {
            return false;
        }

        $affected = (new QueryBuilder($this->connection))
            ->table('blog_comments')
            ->where('id', $comment->getId())
            ->update([
                'tenant_id' => $comment->getTenantId(),
                'post_id' => $comment->getPostId(),
                'parent_id' => $comment->getParentId(),
                'user_id' => $comment->getUserId(),
                'guest_name' => $comment->getGuestName(),
                'guest_email' => $comment->getGuestEmail(),
                'content' => $comment->getContent(),
                'status' => $comment->getStatus()->value,
                'is_anonymous' => $comment->isAnonymous() ? 1 : 0,
                'updated_at' => $comment->getUpdatedAt(),
            ]);

        return $affected >= 0;
    }

    public function delete(int $id): bool
    {
        $affected = (new QueryBuilder($this->connection))
            ->table('blog_comments')
            ->where('id', $id)
            ->delete();

        return $affected >= 0;
    }

    public function countByPostId(int $postId, bool $onlyApproved = true): int
    {
        $qb = (new QueryBuilder($this->connection))
            ->table('blog_comments')
            ->where('post_id', $postId);

        if ($onlyApproved) {
            $qb->where('status', BlogCommentStatus::APPROVED->value);
        }

        return $qb->count();
    }

    public function paginate(string $tenantId = 'default', int $page = 1, int $perPage = 20, array $filters = []): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        $qb = (new QueryBuilder($this->connection))
            ->table('blog_comments', 'c')
            ->leftJoin('blog_posts', 'p.id', '=', 'c.post_id', 'p')
            ->select('c.*', 'p.slug as post_slug')
            ->where('c.tenant_id', $tenantId)
            ->orderBy('c.created_at', 'DESC')
            ->limit($perPage)
            ->offset($offset);

        if (!empty($filters['status'])) {
            $qb->where('c.status', $filters['status']);
        }

        if (!empty($filters['post_id'])) {
            $qb->where('c.post_id', (int)$filters['post_id']);
        }

        $rows = $qb->get();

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
            (string)$row['updated_at'],
            !empty($row['is_anonymous'])
        );
    }
}
