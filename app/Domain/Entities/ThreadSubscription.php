<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Domain\Enums\SubscriptionLevel;

class ThreadSubscription
{
    public int $user_id = 0;
    public int $thread_id = 0;
    public string $level = 'watching';
    public string $tenant_id = 'default';
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }

    public function getSubscriptionLevel(): SubscriptionLevel
    {
        return SubscriptionLevel::fromValue($this->level);
    }

    public function setSubscriptionLevel(SubscriptionLevel $level): void
    {
        $this->level = $level->value;
    }
}
