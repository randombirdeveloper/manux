<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Plugins\BlogPlugin\Domain\Entities\BlogPostRevision;
use App\Plugins\BlogPlugin\Domain\Enums\BlogReviewStatus;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRevisionRepositoryInterface;
use PDO;

class PdoBlogPostRevisionRepository implements BlogPostRevisionRepositoryInterface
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

    public function findById(int $id): ?BlogPostRevision
    {
        $row = (new QueryBuilder($this->connection))
            ->table('blog_post_revisions')
            ->where('id', $id)
            ->first();

        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function findByIds(array $ids): array
    {
        $cleanIds = array_values(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0));
        if (empty($cleanIds)) {
            return [];
        }

        $rows = (new QueryBuilder($this->connection))
            ->table('blog_post_revisions')
            ->whereIn('id', $cleanIds)
            ->get();

        $results = [];
        foreach ($rows as $row) {
            $entity = $this->hydrate($row);
            if ($entity->getId() !== null) {
                $results[$entity->getId()] = $entity;
            }
        }

        return $results;
    }

    public function findLatestByPostId(int $postId): ?BlogPostRevision
    {
        $row = (new QueryBuilder($this->connection))
            ->table('blog_post_revisions')
            ->where('post_id', $postId)
            ->orderBy('revision_number', 'DESC')
            ->first();

        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function findByPostIdAndNumber(int $postId, int $revisionNumber): ?BlogPostRevision
    {
        $row = (new QueryBuilder($this->connection))
            ->table('blog_post_revisions')
            ->where('post_id', $postId)
            ->where('revision_number', $revisionNumber)
            ->first();

        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function save(BlogPostRevision $revision): int
    {
        $id = (new QueryBuilder($this->connection))
            ->table('blog_post_revisions')
            ->insertGetId([
                'post_id' => $revision->getPostId(),
                'revision_number' => $revision->getRevisionNumber(),
                'author_id' => $revision->getAuthorId(),
                'reviewer_id' => $revision->getReviewerId(),
                'title' => $revision->getRawTitle(),
                'excerpt' => $revision->getRawExcerpt(),
                'content' => $revision->getRawContent(),
                'cover_image_path' => $revision->getCoverImagePath(),
                'status' => $revision->getStatus()->value,
                'version' => $revision->getVersion(),
                'is_ai_generated' => $revision->isAiGenerated() ? 1 : 0,
                'feedback_note' => $revision->getFeedbackNote(),
                'created_at' => $revision->getCreatedAt(),
                'updated_at' => $revision->getUpdatedAt(),
                'reviewed_at' => $revision->getReviewedAt(),
            ]);

        $intId = (int)$id;
        $revision->setId($intId);
        return $intId;
    }

    public function update(BlogPostRevision $revision): bool
    {
        if ($revision->getId() === null) {
            return false;
        }

        $affected = (new QueryBuilder($this->connection))
            ->table('blog_post_revisions')
            ->where('id', $revision->getId())
            ->update([
                'post_id' => $revision->getPostId(),
                'revision_number' => $revision->getRevisionNumber(),
                'author_id' => $revision->getAuthorId(),
                'reviewer_id' => $revision->getReviewerId(),
                'title' => $revision->getRawTitle(),
                'excerpt' => $revision->getRawExcerpt(),
                'content' => $revision->getRawContent(),
                'cover_image_path' => $revision->getCoverImagePath(),
                'status' => $revision->getStatus()->value,
                'version' => $revision->getVersion(),
                'is_ai_generated' => $revision->isAiGenerated() ? 1 : 0,
                'feedback_note' => $revision->getFeedbackNote(),
                'updated_at' => $revision->getUpdatedAt(),
                'reviewed_at' => $revision->getReviewedAt(),
            ]);

        return $affected >= 0;
    }

    public function getRevisionsByPostId(int $postId): array
    {
        $rows = (new QueryBuilder($this->connection))
            ->table('blog_post_revisions')
            ->where('post_id', $postId)
            ->orderBy('revision_number', 'DESC')
            ->get();

        $results = [];
        foreach ($rows as $row) {
            $results[] = $this->hydrate($row);
        }

        return $results;
    }

    public function getPendingReviews(string $tenantId = 'default'): array
    {
        $rows = (new QueryBuilder($this->connection))
            ->table('blog_post_revisions', 'r')
            ->join('blog_posts', 'blog_posts.id', '=', 'r.post_id', 'p')
            ->select('r.*', 'p.slug as post_slug')
            ->where('p.tenant_id', $tenantId)
            ->where('r.status', BlogReviewStatus::REVIEW_PENDING->value)
            ->whereNull('p.deleted_at')
            ->orderBy('r.updated_at', 'ASC')
            ->get();

        $results = [];
        foreach ($rows as $row) {
            $results[] = $this->hydrate($row);
        }

        return $results;
    }

    public function syncCategories(int $revisionId, array $categoryIds): void
    {
        $this->syncPivot('blog_revision_categories', 'category_id', $revisionId, $categoryIds);
    }

    public function syncTags(int $revisionId, array $tagIds): void
    {
        $this->syncPivot('blog_revision_tags', 'tag_id', $revisionId, $tagIds);
    }

    public function syncMedia(int $revisionId, array $mediaIds): void
    {
        $this->syncPivot('blog_revision_media', 'media_id', $revisionId, $mediaIds);
    }

    private function syncPivot(string $table, string $column, int $revisionId, array $ids): void
    {
        (new QueryBuilder($this->connection))->table($table)->where('revision_id', $revisionId)->delete();
        if (empty($ids)) {
            return;
        }
        $rows = array_map(static fn ($id) => ['revision_id' => $revisionId, $column => (int)$id], $ids);
        (new QueryBuilder($this->connection))->table($table)->batchInsert($rows);
    }

    public function getCategoryIds(int $revisionId): array
    {
        return array_map('intval', (new QueryBuilder($this->connection))->table('blog_revision_categories')->where('revision_id', $revisionId)->pluck('category_id'));
    }

    public function getTagIds(int $revisionId): array
    {
        return array_map('intval', (new QueryBuilder($this->connection))->table('blog_revision_tags')->where('revision_id', $revisionId)->pluck('tag_id'));
    }

    public function getMediaIds(int $revisionId): array
    {
        return array_map('intval', (new QueryBuilder($this->connection))->table('blog_revision_media')->where('revision_id', $revisionId)->pluck('media_id'));
    }

    private function hydrate(array $row): BlogPostRevision
    {
        return new BlogPostRevision(
            (int)$row['id'],
            (int)$row['post_id'],
            (int)$row['revision_number'],
            (int)$row['author_id'],
            isset($row['reviewer_id']) ? (int)$row['reviewer_id'] : null,
            (string)$row['title'],
            isset($row['excerpt']) ? (string)$row['excerpt'] : null,
            (string)$row['content'],
            isset($row['cover_image_path']) ? (string)$row['cover_image_path'] : null,
            BlogReviewStatus::from((string)$row['status']),
            (int)($row['version'] ?? 1),
            isset($row['feedback_note']) ? (string)$row['feedback_note'] : null,
            (string)$row['created_at'],
            (string)$row['updated_at'],
            isset($row['reviewed_at']) ? (string)$row['reviewed_at'] : null,
            (bool)($row['is_ai_generated'] ?? false)
        );
    }
}
