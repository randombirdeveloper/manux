<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class Bookmark
{
    public int $user_id = 0;
    public int $thread_id = 0;
    public string $tenant_id = 'default';
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}
