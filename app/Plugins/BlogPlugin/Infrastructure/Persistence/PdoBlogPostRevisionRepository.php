<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Plugins\BlogPlugin\Domain\Entities\BlogPostRevision;
use App\Plugins\BlogPlugin\Domain\Enums\BlogReviewStatus;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRevisionRepositoryInterface;
use PDO;

class PdoBlogPostRevisionRepository implements BlogPostRevisionRepositoryInterface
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

    public function findById(int $id): ?BlogPostRevision
    {
        $stmt = $this->pdo->prepare('SELECT * FROM blog_post_revisions WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function findByIds(array $ids): array
    {
        $cleanIds = array_values(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id > 0));
        if (empty($cleanIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $stmt = $this->pdo->prepare("SELECT * FROM blog_post_revisions WHERE id IN ({$placeholders})");
        $stmt->execute($cleanIds);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
        $stmt = $this->pdo->prepare('SELECT * FROM blog_post_revisions WHERE post_id = :post_id ORDER BY revision_number DESC LIMIT 1');
        $stmt->execute(['post_id' => $postId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function findByPostIdAndNumber(int $postId, int $revisionNumber): ?BlogPostRevision
    {
        $stmt = $this->pdo->prepare('SELECT * FROM blog_post_revisions WHERE post_id = :post_id AND revision_number = :rev_num LIMIT 1');
        $stmt->execute(['post_id' => $postId, 'rev_num' => $revisionNumber]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function save(BlogPostRevision $revision): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO blog_post_revisions (
            post_id, revision_number, author_id, reviewer_id, title, excerpt,
            content, cover_image_path, status, version, is_ai_generated, feedback_note,
            created_at, updated_at, reviewed_at
        ) VALUES (
            :post_id, :revision_number, :author_id, :reviewer_id, :title, :excerpt,
            :content, :cover_image_path, :status, :version, :is_ai_generated, :feedback_note,
            :created_at, :updated_at, :reviewed_at
        )');

        $stmt->execute([
            'post_id' => $revision->getPostId(),
            'revision_number' => $revision->getRevisionNumber(),
            'author_id' => $revision->getAuthorId(),
            'reviewer_id' => $revision->getReviewerId(),
            'title' => $revision->getTitle(),
            'excerpt' => $revision->getExcerpt(),
            'content' => $revision->getContent(),
            'cover_image_path' => $revision->getCoverImagePath(),
            'status' => $revision->getStatus()->value,
            'version' => $revision->getVersion(),
            'is_ai_generated' => $revision->isAiGenerated() ? 1 : 0,
            'feedback_note' => $revision->getFeedbackNote(),
            'created_at' => $revision->getCreatedAt(),
            'updated_at' => $revision->getUpdatedAt(),
            'reviewed_at' => $revision->getReviewedAt(),
        ]);

        $id = (int)$this->pdo->lastInsertId();
        $revision->setId($id);
        return $id;
    }

    public function update(BlogPostRevision $revision): bool
    {
        if ($revision->getId() === null) {
            return false;
        }

        $stmt = $this->pdo->prepare('UPDATE blog_post_revisions SET
            post_id = :post_id,
            revision_number = :revision_number,
            author_id = :author_id,
            reviewer_id = :reviewer_id,
            title = :title,
            excerpt = :excerpt,
            content = :content,
            cover_image_path = :cover_image_path,
            status = :status,
            version = :version,
            is_ai_generated = :is_ai_generated,
            feedback_note = :feedback_note,
            updated_at = :updated_at,
            reviewed_at = :reviewed_at
            WHERE id = :id');

        return $stmt->execute([
            'id' => $revision->getId(),
            'post_id' => $revision->getPostId(),
            'revision_number' => $revision->getRevisionNumber(),
            'author_id' => $revision->getAuthorId(),
            'reviewer_id' => $revision->getReviewerId(),
            'title' => $revision->getTitle(),
            'excerpt' => $revision->getExcerpt(),
            'content' => $revision->getContent(),
            'cover_image_path' => $revision->getCoverImagePath(),
            'status' => $revision->getStatus()->value,
            'version' => $revision->getVersion(),
            'is_ai_generated' => $revision->isAiGenerated() ? 1 : 0,
            'feedback_note' => $revision->getFeedbackNote(),
            'updated_at' => $revision->getUpdatedAt(),
            'reviewed_at' => $revision->getReviewedAt(),
        ]);
    }

    public function getRevisionsByPostId(int $postId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM blog_post_revisions WHERE post_id = :post_id ORDER BY revision_number DESC');
        $stmt->execute(['post_id' => $postId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $results = [];
        foreach ($rows as $row) {
            $results[] = $this->hydrate($row);
        }

        return $results;
    }

    public function getPendingReviews(string $tenantId = 'default'): array
    {
        $stmt = $this->pdo->prepare('SELECT r.*, p.slug as post_slug
            FROM blog_post_revisions r
            INNER JOIN blog_posts p ON p.id = r.post_id
            WHERE p.tenant_id = :tenant_id AND r.status = :status AND p.deleted_at IS NULL
            ORDER BY r.updated_at ASC');
        $stmt->execute([
            'tenant_id' => $tenantId,
            'status' => BlogReviewStatus::REVIEW_PENDING->value,
        ]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $results = [];
        foreach ($rows as $row) {
            $results[] = $this->hydrate($row);
        }

        return $results;
    }

    public function syncCategories(int $revisionId, array $categoryIds): void
    {
        $del = $this->pdo->prepare('DELETE FROM blog_revision_categories WHERE revision_id = :rev_id');
        $del->execute(['rev_id' => $revisionId]);

        if (empty($categoryIds)) {
            return;
        }

        $ins = $this->pdo->prepare('INSERT INTO blog_revision_categories (revision_id, category_id) VALUES (:rev_id, :cat_id)');
        foreach ($categoryIds as $catId) {
            $ins->execute(['rev_id' => $revisionId, 'cat_id' => (int)$catId]);
        }
    }

    public function syncTags(int $revisionId, array $tagIds): void
    {
        $del = $this->pdo->prepare('DELETE FROM blog_revision_tags WHERE revision_id = :rev_id');
        $del->execute(['rev_id' => $revisionId]);

        if (empty($tagIds)) {
            return;
        }

        $ins = $this->pdo->prepare('INSERT INTO blog_revision_tags (revision_id, tag_id) VALUES (:rev_id, :tag_id)');
        foreach ($tagIds as $tagId) {
            $ins->execute(['rev_id' => $revisionId, 'tag_id' => (int)$tagId]);
        }
    }

    public function syncMedia(int $revisionId, array $mediaIds): void
    {
        $del = $this->pdo->prepare('DELETE FROM blog_revision_media WHERE revision_id = :rev_id');
        $del->execute(['rev_id' => $revisionId]);

        if (empty($mediaIds)) {
            return;
        }

        $ins = $this->pdo->prepare('INSERT INTO blog_revision_media (revision_id, media_id) VALUES (:rev_id, :med_id)');
        foreach ($mediaIds as $mediaId) {
            $ins->execute(['rev_id' => $revisionId, 'med_id' => (int)$mediaId]);
        }
    }

    public function getCategoryIds(int $revisionId): array
    {
        $stmt = $this->pdo->prepare('SELECT category_id FROM blog_revision_categories WHERE revision_id = :rev_id');
        $stmt->execute(['rev_id' => $revisionId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function getTagIds(int $revisionId): array
    {
        $stmt = $this->pdo->prepare('SELECT tag_id FROM blog_revision_tags WHERE revision_id = :rev_id');
        $stmt->execute(['rev_id' => $revisionId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function getMediaIds(int $revisionId): array
    {
        $stmt = $this->pdo->prepare('SELECT media_id FROM blog_revision_media WHERE revision_id = :rev_id');
        $stmt->execute(['rev_id' => $revisionId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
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
