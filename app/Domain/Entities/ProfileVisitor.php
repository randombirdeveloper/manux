<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class ProfileVisitor
{
    public ?int $id = null;
    public int $profile_user_id = 0;
    public int $visitor_user_id = 0;
    public string $visited_at = '';

    public function __construct()
    {
        $this->visited_at = date('Y-m-d H:i:s');
    }
}
