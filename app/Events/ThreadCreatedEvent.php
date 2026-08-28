<?php

declare(strict_types=1);

namespace App\Events;

class ThreadCreatedEvent
{
    public int $thread_id = 0;
    public int $user_id = 0;
    public int $category_id = 0;
    public string $title = '';
    public string $slug = '';
}

