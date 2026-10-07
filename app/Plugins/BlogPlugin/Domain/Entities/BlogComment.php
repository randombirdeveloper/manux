<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Domain\Entities;

use App\Plugins\BlogPlugin\Domain\Enums\BlogCommentStatus;

class BlogComment
{
    private array $replies = [];
    private ?array $authorData = null;

    public function __construct(
        private ?int $id,
        private string $tenantId,
        private int $postId,
        private ?int $parentId,
        private ?int $userId,
        private ?string $guestName,
        private ?string $guestEmail,
        private string $content,
        private BlogCommentStatus $status,
        private ?string $ipAddress,
        private ?string $userAgent,
        private string $createdAt,
        private string $updatedAt,
        private bool $isAnonymous = false
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getTenantId(): string
    {
        return $this->tenantId;
    }

    public function getPostId(): int
    {
        return $this->postId;
    }

    public function getParentId(): ?int
    {
        return $this->parentId;
    }

    public function setParentId(?int $parentId): void
    {
        $this->parentId = $parentId;
    }

    public function getUserId(): ?int
    {
        return $this->userId;
    }

    public function getGuestName(): ?string
    {
        return $this->guestName;
    }

    public function setGuestName(?string $name): void
    {
        $this->guestName = $name;
    }

    public function getGuestEmail(): ?string
    {
        return $this->guestEmail;
    }

    public function setGuestEmail(?string $email): void
    {
        $this->guestEmail = $email;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function setContent(string $content): void
    {
        $this->content = $content;
    }

    public function getStatus(): BlogCommentStatus
    {
        return $this->status;
    }

    public function setStatus(BlogCommentStatus $status): void
    {
        $this->status = $status;
    }

    public function getIpAddress(): ?string
    {
        return $this->ipAddress;
    }

    public function getUserAgent(): ?string
    {
        return $this->userAgent;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): string
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(string $updatedAt): void
    {
        $this->updatedAt = $updatedAt;
    }

    public function getReplies(): array
    {
        return $this->replies;
    }

    public function setReplies(array $replies): void
    {
        $this->replies = $replies;
    }

    public function addReply(BlogComment $reply): void
    {
        $this->replies[] = $reply;
    }

    public function getAuthorData(): ?array
    {
        return $this->authorData;
    }

    public function setAuthorData(?array $authorData): void
    {
        $this->authorData = $authorData;
    }

    public function isAnonymous(): bool
    {
        return $this->isAnonymous;
    }

    public function setIsAnonymous(bool $isAnonymous): void
    {
        $this->isAnonymous = $isAnonymous;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'tenant_id' => $this->tenantId,
            'post_id' => $this->postId,
            'parent_id' => $this->parentId,
            'user_id' => $this->userId,
            'guest_name' => $this->guestName,
            'guest_email' => $this->guestEmail,
            'content' => $this->content,
            'status' => $this->status->value,
            'ip_address' => $this->ipAddress,
            'user_agent' => $this->userAgent,
            'is_anonymous' => $this->isAnonymous,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }

    public function toPublicArray(): array
    {
        $anonymousLabel = function_exists('__') ? (string)__('blog.common.anonymous_author') : '';
        $guestLabel = function_exists('__') ? (string)__('blog.common.guest') : '';
        $authorName = $this->isAnonymous
            ? $anonymousLabel
            : ($this->userId ? (string)($this->authorData['username'] ?? $anonymousLabel) : ($this->guestName ?? $guestLabel));

        return [
            'id' => $this->id,
            'post_id' => $this->postId,
            'parent_id' => $this->parentId,
            'content' => $this->content,
            'status' => $this->status->value,
            'is_anonymous' => $this->isAnonymous,
            'author_name' => $authorName,
            'created_at' => $this->createdAt,
        ];
    }
}
