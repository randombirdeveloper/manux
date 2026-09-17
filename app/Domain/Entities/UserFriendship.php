<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Domain\Enums\FriendshipStatus;

class UserFriendship
{
    public const int STATUS_PENDING = 0;
    public const int STATUS_ACCEPTED = 1;
    public const int STATUS_REJECTED = 2;
    public const int STATUS_BLOCKED = 3;

    public ?int $id = null;
    public int $requester_id = 0;
    public int $addressee_id = 0;
    public int $status = 0;
    public string $created_at = '';
    public string $updated_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = date('Y-m-d H:i:s');
        $this->status = FriendshipStatus::PENDING->value;
    }

    public function getStatus(): FriendshipStatus
    {
        return FriendshipStatus::fromValue($this->status);
    }

    public function setStatus(int|string|FriendshipStatus $status): void
    {
        $this->status = FriendshipStatus::fromValue($status)->value;
    }

    public function isAccepted(): bool
    {
        return $this->getStatus() === FriendshipStatus::ACCEPTED;
    }

    public function isPending(): bool
    {
        return $this->getStatus() === FriendshipStatus::PENDING;
    }

    public function isRejected(): bool
    {
        return $this->getStatus() === FriendshipStatus::REJECTED;
    }

    public function isBlocked(): bool
    {
        return $this->getStatus() === FriendshipStatus::BLOCKED;
    }
}
