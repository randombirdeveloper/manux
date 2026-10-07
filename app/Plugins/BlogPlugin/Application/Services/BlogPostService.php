<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Application\Services;

use App\Events\EventDispatcher;
use App\Exceptions\OptimisticLockException;
use App\Plugins\BlogPlugin\Domain\Entities\BlogPost;
use App\Plugins\BlogPlugin\Domain\Entities\BlogPostRevision;
use App\Plugins\BlogPlugin\Domain\Enums\BlogPostStatus;
use App\Plugins\BlogPlugin\Domain\Enums\BlogReviewStatus;
use App\Plugins\BlogPlugin\Domain\Events\BlogPostCreatedEvent;
use App\Plugins\BlogPlugin\Domain\Events\BlogPostPublishedEvent;
use App\Plugins\BlogPlugin\Domain\Events\BlogPostReviewRequestedEvent;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRevisionRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogSlugHistoryRepositoryInterface;
use InvalidArgumentException;

class BlogPostService
{
    public function __construct(
        private readonly BlogPostRepositoryInterface $postRepo,
        private readonly BlogPostRevisionRepositoryInterface $revisionRepo,
        private readonly BlogSlugHistoryRepositoryInterface $slugHistoryRepo,
        private readonly BlogSlugService $slugService,
        private readonly ?EventDispatcher $dispatcher = null
    ) {
    }

    public function createPost(array $data, int $authorId, string $tenantId = 'default'): BlogPost
    {
        $title = trim((string)($data['title'] ?? ''));
        if ($title === '') {
            throw new InvalidArgumentException('blog.validation.title_required');
        }

        $content = (string)($data['content'] ?? '');
        $excerpt = isset($data['excerpt']) && trim((string)$data['excerpt']) !== '' ? trim((string)$data['excerpt']) : null;
        $coverPath = isset($data['cover_image_path']) ? (string)$data['cover_image_path'] : null;
        $commentStatus = (string)($data['comment_status'] ?? 'open');
        $slug = !empty($data['slug']) ? $this->slugService->generateUniqueSlug((string)$data['slug'], null, $tenantId) : $this->slugService->generateUniqueSlug($title, null, $tenantId);

        $now = date('Y-m-d H:i:s');
        $readingTime = $this->calculateReadingTime($content);

        $post = new BlogPost(
            null,
            $tenantId,
            $authorId,
            null,
            null,
            null,
            $slug,
            BlogPostStatus::DRAFT,
            $readingTime,
            $commentStatus,
            0,
            $now,
            $now
        );

        $postId = $this->postRepo->save($post);
        $post->setId($postId);

        $isAiGenerated = !empty($data['is_ai_generated']);

        $revision = new BlogPostRevision(
            null,
            $postId,
            1,
            $authorId,
            null,
            $title,
            $excerpt,
            $content,
            $coverPath,
            BlogReviewStatus::DRAFT,
            1,
            null,
            $now,
            $now,
            null,
            $isAiGenerated
        );

        $revisionId = $this->revisionRepo->save($revision);
        $post->setCurrentRevisionId($revisionId);
        $this->postRepo->update($post);

        if (!empty($data['category_ids']) && is_array($data['category_ids'])) {
            $this->revisionRepo->syncCategories($revisionId, $data['category_ids']);
        }

        if (!empty($data['tag_ids']) && is_array($data['tag_ids'])) {
            $this->revisionRepo->syncTags($revisionId, $data['tag_ids']);
        }

        if (!empty($data['media_ids']) && is_array($data['media_ids'])) {
            $this->revisionRepo->syncMedia($revisionId, $data['media_ids']);
        }

        $post->setCurrentRevision($revision);

        if ($this->dispatcher !== null) {
            $this->dispatcher->dispatch(new BlogPostCreatedEvent($post, $revision));
        }

        return $post;
    }

    public function updateDraft(int $postId, array $data, int $authorId, string $tenantId = 'default'): BlogPostRevision
    {
        $post = $this->postRepo->findById($postId);
        if ($post === null || $post->getTenantId() !== $tenantId) {
            throw new InvalidArgumentException('blog.errors.post_not_found');
        }

        $currentRev = $post->getCurrentRevisionId() !== null ? $this->revisionRepo->findById($post->getCurrentRevisionId()) : null;
        $now = date('Y-m-d H:i:s');

        $expectedVersion = isset($data['version']) ? (int)$data['version'] : null;

        $title = trim((string)($data['title'] ?? ($currentRev ? $currentRev->getTitle() : '')));
        $content = (string)($data['content'] ?? ($currentRev ? $currentRev->getContent() : ''));
        $excerpt = isset($data['excerpt']) ? trim((string)$data['excerpt']) : ($currentRev ? $currentRev->getExcerpt() : null);
        $coverPath = array_key_exists('cover_image_path', $data) ? $data['cover_image_path'] : ($currentRev ? $currentRev->getCoverImagePath() : null);
        $isAiGenerated = array_key_exists('is_ai_generated', $data)
            ? (bool)$data['is_ai_generated']
            : ($currentRev ? $currentRev->isAiGenerated() : false);
        $readingTime = $this->calculateReadingTime($content);

        if ($post->getStatus() === BlogPostStatus::PUBLISHED && $currentRev !== null && $currentRev->getId() === $post->getPublishedRevisionId()) {
            $newRevisionNumber = $currentRev->getRevisionNumber() + 1;
            $newRev = new BlogPostRevision(
                null,
                $postId,
                $newRevisionNumber,
                $authorId,
                null,
                $title,
                $excerpt,
                $content,
                $coverPath,
                BlogReviewStatus::DRAFT,
                1,
                null,
                $now,
                $now,
                null,
                $isAiGenerated
            );

            $newRevId = $this->revisionRepo->save($newRev);
            $newRev->setId($newRevId);
            $post->setCurrentRevisionId($newRevId);
            $post->setReadingTime($readingTime);
            $post->setUpdatedAt($now);
            $this->postRepo->update($post);

            $currentRevId = (int)$currentRev->getId();
            $categoryIds = $data['category_ids'] ?? ($currentRevId > 0 ? $this->revisionRepo->getCategoryIds($currentRevId) : []);
            $tagIds = $data['tag_ids'] ?? ($currentRevId > 0 ? $this->revisionRepo->getTagIds($currentRevId) : []);
            $mediaIds = $data['media_ids'] ?? ($currentRevId > 0 ? $this->revisionRepo->getMediaIds($currentRevId) : []);

            $this->revisionRepo->syncCategories($newRevId, (array)$categoryIds);
            $this->revisionRepo->syncTags($newRevId, (array)$tagIds);
            $this->revisionRepo->syncMedia($newRevId, (array)$mediaIds);

            return $newRev;
        }

        if ($currentRev !== null) {
            if ($expectedVersion !== null && $currentRev->getVersion() !== $expectedVersion) {
                throw new OptimisticLockException('blog.errors.concurrency_conflict');
            }

            $currentRev->setTitle($title);
            $currentRev->setContent($content);
            $currentRev->setExcerpt($excerpt);
            $currentRev->setCoverImagePath($coverPath);
            $currentRev->setIsAiGenerated($isAiGenerated);
            $currentRev->setVersion($currentRev->getVersion() + 1);
            $currentRev->setUpdatedAt($now);
            $this->revisionRepo->update($currentRev);

            $cId = (int)$currentRev->getId();
            if ($cId > 0) {
                if (isset($data['category_ids']) && is_array($data['category_ids'])) {
                    $this->revisionRepo->syncCategories($cId, $data['category_ids']);
                }
                if (isset($data['tag_ids']) && is_array($data['tag_ids'])) {
                    $this->revisionRepo->syncTags($cId, $data['tag_ids']);
                }
                if (isset($data['media_ids']) && is_array($data['media_ids'])) {
                    $this->revisionRepo->syncMedia($cId, $data['media_ids']);
                }
            }

            $post->setReadingTime($readingTime);
            $post->setUpdatedAt($now);
            $this->postRepo->update($post);

            return $currentRev;
        }

        throw new InvalidArgumentException('blog.errors.revision_not_found');
    }

    public function submitForReview(int $postId, string $tenantId = 'default'): BlogPostRevision
    {
        return $this->publisher()->submitForReview($postId, $tenantId);
    }

    public function publishRevision(int $postId, int $revisionId, ?int $reviewerId = null, string $tenantId = 'default', ?bool $isAiGenerated = null): BlogPost
    {
        return $this->publisher()->publishRevision($postId, $revisionId, $reviewerId, $tenantId, $isAiGenerated);
    }

    public function rejectRevision(int $postId, int $revisionId, string $feedbackNote, ?int $reviewerId = null, string $tenantId = 'default'): BlogPostRevision
    {
        return $this->publisher()->rejectRevision($postId, $revisionId, $feedbackNote, $reviewerId, $tenantId);
    }

    private function publisher(): BlogPostPublisher
    {
        return new BlogPostPublisher(
            $this->postRepo,
            $this->revisionRepo,
            $this->slugHistoryRepo,
            $this->slugService,
            $this->dispatcher
        );
    }

    public function trashPost(int $postId, string $tenantId = 'default'): bool
    {
        $post = $this->postRepo->findById($postId);
        if ($post === null || $post->getTenantId() !== $tenantId) {
            return false;
        }

        $post->setStatus(BlogPostStatus::TRASHED);
        $post->setDeletedAt(date('Y-m-d H:i:s'));
        return $this->postRepo->update($post);
    }

    public function restorePost(int $postId, string $tenantId = 'default'): bool
    {
        $post = $this->postRepo->findById($postId, true);
        if ($post === null || $post->getTenantId() !== $tenantId) {
            return false;
        }

        $post->setStatus(BlogPostStatus::DRAFT);
        $post->setDeletedAt(null);
        $post->setUpdatedAt(date('Y-m-d H:i:s'));
        return $this->postRepo->update($post);
    }

    public function calculateReadingTime(string $content): int
    {
        $wordCount = str_word_count(strip_tags($content));
        return max(1, (int)ceil($wordCount / 200));
    }
}
