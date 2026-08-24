<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Database\Attributes\Column;
use App\Database\Attributes\Entity;

#[Entity(table: 'thread_subscriptions')]
class ThreadSubscription
{
    #[Column(type: 'integer')]
    public int $user_id = 0;

    #[Column(type: 'integer')]
    public int $thread_id = 0;

    #[Column(type: 'string')]
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}

