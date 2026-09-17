<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Application\Services;

use App\Events\EventDispatcher;
use App\Plugins\BlogPlugin\Domain\Entities\BlogPost;
use App\Plugins\BlogPlugin\Domain\Entities\BlogPostRevision;
use App\Plugins\BlogPlugin\Domain\Enums\BlogPostStatus;
use App\Plugins\BlogPlugin\Domain\Enums\BlogReviewStatus;
use App\Plugins\BlogPlugin\Domain\Events\BlogPostPublishedEvent;
use App\Plugins\BlogPlugin\Domain\Events\BlogPostReviewRequestedEvent;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRevisionRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogSlugHistoryRepositoryInterface;
use InvalidArgumentException;

final class BlogPostPublisher
{
    public function __construct(
        private readonly BlogPostRepositoryInterface $postRepo,
        private readonly BlogPostRevisionRepositoryInterface $revisionRepo,
        private readonly BlogSlugHistoryRepositoryInterface $slugHistoryRepo,
        private readonly BlogSlugService $slugService,
        private readonly ?EventDispatcher $dispatcher = null
    ) {
    }

    public function submitForReview(int $postId, string $tenantId = 'default'): BlogPostRevision
    {
        $post = $this->postRepo->findById($postId);
        if ($post === null || $post->getTenantId() !== $tenantId) {
            throw new InvalidArgumentException('blog.errors.post_not_found');
        }

        $rev = $this->revisionRepo->findById((int)$post->getCurrentRevisionId());
        if ($rev === null) {
            throw new InvalidArgumentException('blog.errors.revision_not_found');
        }

        $rev->setStatus(BlogReviewStatus::REVIEW_PENDING);
        $rev->setUpdatedAt(date('Y-m-d H:i:s'));
        $this->revisionRepo->update($rev);

        if ($this->dispatcher !== null) {
            $this->dispatcher->dispatch(new BlogPostReviewRequestedEvent($post, $rev));
        }

        return $rev;
    }

    public function publishRevision(int $postId, int $revisionId, ?int $reviewerId = null, string $tenantId = 'default', ?bool $isAiGenerated = null): BlogPost
    {
        $post = $this->postRepo->findById($postId);
        if ($post === null || $post->getTenantId() !== $tenantId) {
            throw new InvalidArgumentException('blog.errors.post_not_found');
        }

        $rev = $this->revisionRepo->findById($revisionId);
        if ($rev === null || $rev->getPostId() !== $postId) {
            throw new InvalidArgumentException('blog.errors.revision_not_found');
        }

        if ($isAiGenerated !== null) {
            $rev->setIsAiGenerated($isAiGenerated);
        }

        $now = date('Y-m-d H:i:s');
        $rev->setStatus(BlogReviewStatus::APPROVED);
        $rev->setReviewerId($reviewerId);
        $rev->setReviewedAt($now);
        $rev->setUpdatedAt($now);
        $this->revisionRepo->update($rev);

        $newSlug = $this->slugService->generateUniqueSlug($rev->getTitle(), $postId, $tenantId);
        if ($post->getSlug() !== $newSlug && $post->getStatus() === BlogPostStatus::PUBLISHED) {
            $this->slugHistoryRepo->record($tenantId, $postId, $post->getSlug(), $newSlug, 'post');
        }

        $wordCount = str_word_count(strip_tags($rev->getContent()));
        $readingTime = max(1, (int)ceil($wordCount / 200));

        $post->setSlug($newSlug);
        $post->setStatus(BlogPostStatus::PUBLISHED);
        $post->setCurrentRevisionId($rev->getId());
        $post->setPublishedRevisionId($rev->getId());
        $post->setLiveRevisionId($rev->getId());
        $post->setReadingTime($readingTime);
        $post->setUpdatedAt($now);

        if ($post->getPublishedAt() === null) {
            $post->setPublishedAt($now);
        }

        $this->postRepo->update($post);

        $post->setCurrentRevision($rev);
        $post->setLiveRevision($rev);

        if ($this->dispatcher !== null) {
            $this->dispatcher->dispatch(new BlogPostPublishedEvent($post, $rev));
        }

        return $post;
    }

    public function rejectRevision(int $postId, int $revisionId, string $feedbackNote, ?int $reviewerId = null, string $tenantId = 'default'): BlogPostRevision
    {
        $post = $this->postRepo->findById($postId);
        if ($post === null || $post->getTenantId() !== $tenantId) {
            throw new InvalidArgumentException('blog.errors.post_not_found');
        }

        $rev = $this->revisionRepo->findById($revisionId);
        if ($rev === null || $rev->getPostId() !== $postId) {
            throw new InvalidArgumentException('blog.errors.revision_not_found');
        }

        $now = date('Y-m-d H:i:s');
        $rev->setStatus(BlogReviewStatus::REJECTED);
        $rev->setFeedbackNote($feedbackNote);
        $rev->setReviewerId($reviewerId);
        $rev->setReviewedAt($now);
        $rev->setUpdatedAt($now);
        $this->revisionRepo->update($rev);

        return $rev;
    }
}
