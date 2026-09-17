<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use DateTimeImmutable;

class PendingEmailChange
{
    public ?int $id = null;
    public int $user_id = 0;
    public string $new_email = '';
    public string $token_hash = '';
    public string $expires_at = '';
    public string $created_at = '';
    public ?string $used_at = null;

    public function __construct(array $attributes = [])
    {
        foreach ($attributes as $key => $val) {
            if (property_exists($this, $key)) {
                $this->{$key} = $val;
            }
        }
        if (empty($this->created_at)) {
            $this->created_at = date('Y-m-d H:i:s');
        }
    }

    public function isExpired(): bool
    {
        if (empty($this->expires_at)) {
            return true;
        }

        try {
            $expiry = new DateTimeImmutable($this->expires_at);
            return $expiry->getTimestamp() < (new DateTimeImmutable())->getTimestamp();
        } catch (\Throwable) {
            return true;
        }
    }

    public function isUsed(): bool
    {
        return $this->used_at !== null && $this->used_at !== '';
    }

    public function isValid(): bool
    {
        return !$this->isExpired() && !$this->isUsed();
    }
}
