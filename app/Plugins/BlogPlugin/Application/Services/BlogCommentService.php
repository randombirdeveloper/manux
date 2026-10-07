<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Application\Services;

use App\Events\EventDispatcher;
use App\Plugins\BlogPlugin\Domain\Entities\BlogComment;
use App\Plugins\BlogPlugin\Domain\Enums\BlogCommentStatus;
use App\Plugins\BlogPlugin\Domain\Events\BlogCommentCreatedEvent;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogCommentRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRepositoryInterface;
use InvalidArgumentException;

class BlogCommentService
{
    public function __construct(
        private readonly BlogCommentRepositoryInterface $commentRepo,
        private readonly BlogPostRepositoryInterface $postRepo,
        private readonly ?EventDispatcher $dispatcher = null
    ) {
    }

    public function getTreeForPost(int $postId, string $tenantId = 'default', bool $isModerator = false): array
    {
        $tree = $this->commentRepo->getTreeByPostId($postId, $tenantId, !$isModerator);

        if (!$isModerator) {
            $this->sanitizeGuestEmails($tree);
            $this->sanitizeAnonymousComments($tree);
        }

        return $tree;
    }

    public function addComment(
        int $postId,
        array $data,
        ?int $userId = null,
        ?string $ipAddress = null,
        ?string $userAgent = null,
        string $tenantId = 'default',
        bool $autoApprove = true
    ): BlogComment {
        if (!empty($data['website_url']) || !empty($data['phone_number'])) {
            throw new InvalidArgumentException('blog.comments.spam_detected');
        }

        $post = $this->postRepo->findById($postId);
        if ($post === null || $post->getTenantId() !== $tenantId) {
            throw new InvalidArgumentException('blog.errors.post_not_found');
        }

        if ($post->getCommentStatus() === 'closed') {
            throw new InvalidArgumentException('blog.comments.closed');
        }

        $content = trim((string)($data['content'] ?? ''));
        if ($content === '') {
            throw new InvalidArgumentException('blog.validation.comment_content_required');
        }

        $parentId = isset($data['parent_id']) && (int)$data['parent_id'] > 0 ? (int)$data['parent_id'] : null;

        if ($parentId !== null) {
            $parent = $this->commentRepo->findById($parentId);
            if ($parent === null || $parent->getPostId() !== $postId) {
                $parentId = null;
            }
        }

        $isAnonymous = !empty($data['is_anonymous']);
        $guestName = null;
        $guestEmail = null;

        if ($userId === null) {
            if (!$isAnonymous) {
                $guestName = trim((string)($data['guest_name'] ?? ''));
                $guestEmail = trim((string)($data['guest_email'] ?? ''));

                if ($guestName === '') {
                    throw new InvalidArgumentException('blog.validation.guest_name_required');
                }
                if ($guestEmail === '' || !filter_var($guestEmail, FILTER_VALIDATE_EMAIL)) {
                    throw new InvalidArgumentException('blog.validation.guest_email_invalid');
                }
            }
        }

        $status = $autoApprove ? BlogCommentStatus::APPROVED : BlogCommentStatus::PENDING;
        $now = date('Y-m-d H:i:s');

        $comment = new BlogComment(
            null,
            $tenantId,
            $postId,
            $parentId,
            $userId,
            $guestName,
            $guestEmail,
            $content,
            $status,
            $ipAddress,
            $userAgent,
            $now,
            $now,
            $isAnonymous
        );

        $id = $this->commentRepo->save($comment);
        $comment->setId($id);

        if ($this->dispatcher !== null) {
            $this->dispatcher->dispatch(new BlogCommentCreatedEvent($comment));
        }

        return $comment;
    }

    public function moderate(int $commentId, BlogCommentStatus $status): bool
    {
        $comment = $this->commentRepo->findById($commentId);
        if ($comment === null) {
            return false;
        }

        $comment->setStatus($status);
        $comment->setUpdatedAt(date('Y-m-d H:i:s'));
        return $this->commentRepo->update($comment);
    }

    public function delete(int $commentId): bool
    {
        return $this->commentRepo->delete($commentId);
    }

    public function paginate(string $tenantId = 'default', int $page = 1, int $perPage = 20, array $filters = []): array
    {
        return $this->commentRepo->paginate($tenantId, $page, $perPage, $filters);
    }

    private function sanitizeGuestEmails(array $comments): void
    {
        foreach ($comments as $comment) {
            if ($comment instanceof BlogComment) {
                $comment->setGuestEmail(null);
                if (!empty($comment->getReplies())) {
                    $this->sanitizeGuestEmails($comment->getReplies());
                }
            }
        }
    }

    private function sanitizeAnonymousComments(array $comments): void
    {
        $anonymousLabel = function_exists('__') ? (string)__('blog.common.anonymous_author') : '';
        foreach ($comments as $comment) {
            if ($comment instanceof BlogComment) {
                if ($comment->isAnonymous()) {
                    $comment->setAuthorData(null);
                    $comment->setGuestName($anonymousLabel);
                    $comment->setGuestEmail(null);
                }
                if (!empty($comment->getReplies())) {
                    $this->sanitizeAnonymousComments($comment->getReplies());
                }
            }
        }
    }
}
