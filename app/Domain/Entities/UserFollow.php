<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class UserFollow
{
    public ?int $id = null;
    public int $follower_id = 0;
    public int $following_id = 0;
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}
