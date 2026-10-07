<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class Vote
{
    public ?int $id = null;
    public int $user_id = 0;
    public string $votable_type = 'thread';
    public int $votable_id = 0;
    public int $value = 1;
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}
