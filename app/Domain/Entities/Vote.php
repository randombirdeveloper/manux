<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Database\Attributes\Column;
use App\Database\Attributes\Entity;
use App\Database\Attributes\PrimaryKey;

#[Entity(table: 'votes')]
class Vote
{
    #[PrimaryKey(strategy: 'auto')]
    public ?int $id = null;

    #[Column(type: 'integer')]
    public int $user_id = 0;

    #[Column(type: 'string')]
    public string $votable_type = 'thread'; // thread or post

    #[Column(type: 'integer')]
    public int $votable_id = 0;

    #[Column(type: 'integer')]
    public int $value = 1; // +1 or -1

    #[Column(type: 'string')]
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}
