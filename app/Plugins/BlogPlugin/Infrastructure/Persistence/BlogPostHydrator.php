<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Infrastructure\Persistence;

use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Plugins\BlogPlugin\Domain\Entities\BlogPost;
use App\Plugins\BlogPlugin\Domain\Entities\BlogPostRevision;
use App\Plugins\BlogPlugin\Domain\Enums\BlogPostStatus;
use App\Plugins\BlogPlugin\Domain\Enums\BlogReviewStatus;
use PDO;

final class BlogPostHydrator
{
    public function hydrate(array $row, PDO|MemoryPdo $pdo): BlogPost
    {
        $post = new BlogPost(
            (int)$row['id'],
            (string)$row['tenant_id'],
            (int)$row['author_id'],
            isset($row['current_revision_id']) ? (int)$row['current_revision_id'] : null,
            isset($row['published_revision_id']) ? (int)$row['published_revision_id'] : null,
            isset($row['live_revision_id']) ? (int)$row['live_revision_id'] : null,
            (string)$row['slug'],
            BlogPostStatus::from((string)$row['status']),
            (int)($row['reading_time'] ?? 1),
            (string)($row['comment_status'] ?? 'open'),
            (int)($row['view_count'] ?? 0),
            (string)$row['created_at'],
            (string)$row['updated_at'],
            isset($row['published_at']) ? (string)$row['published_at'] : null,
            isset($row['deleted_at']) ? (string)$row['deleted_at'] : null
        );

        $revisionId = $post->getLiveRevisionId() ?? $post->getPublishedRevisionId() ?? $post->getCurrentRevisionId();
        if ($revisionId !== null) {
            $revRow = (new QueryBuilder($pdo))
                ->table('blog_post_revisions')
                ->where('id', $revisionId)
                ->first();

            if ($revRow) {
                $revision = new BlogPostRevision(
                    (int)$revRow['id'],
                    (int)$revRow['post_id'],
                    (int)$revRow['revision_number'],
                    (int)$revRow['author_id'],
                    isset($revRow['reviewer_id']) ? (int)$revRow['reviewer_id'] : null,
                    (string)$revRow['title'],
                    isset($revRow['excerpt']) ? (string)$revRow['excerpt'] : null,
                    (string)$revRow['content'],
                    isset($revRow['cover_image_path']) ? (string)$revRow['cover_image_path'] : null,
                    BlogReviewStatus::from((string)$revRow['status']),
                    (int)($revRow['version'] ?? 1),
                    isset($revRow['feedback_note']) ? (string)$revRow['feedback_note'] : null,
                    (string)$revRow['created_at'],
                    (string)$revRow['updated_at'],
                    isset($revRow['reviewed_at']) ? (string)$revRow['reviewed_at'] : null,
                    (bool)($revRow['is_ai_generated'] ?? false)
                );
                $post->setCurrentRevision($revision);
                $post->setLiveRevision($revision);
            }
        }

        return $post;
    }
}
