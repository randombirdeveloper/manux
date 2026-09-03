<?php

declare(strict_types=1);

namespace App\Domain\Entities;

final class PostReactionSummary
{
    public function __construct(
        private int $postId,
        private int $total,
        private array $reactions
    ) {
    }

    public function getPostId(): int
    {
        return $this->postId;
    }

    public function getTotal(): int
    {
        return $this->total;
    }

    public function getReactions(): array
    {
        return $this->reactions;
    }

    public function toArray(): array
    {
        return [
            'post_id' => $this->postId,
            'total' => $this->total,
            'reactions' => $this->reactions,
        ];
    }
}
