<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Database\Attributes\Column;
use App\Database\Attributes\Entity;
use App\Database\Attributes\PrimaryKey;

#[Entity(table: 'polls')]
class Poll
{
    #[PrimaryKey(strategy: 'auto')]
    public ?int $id = null;

    #[Column(type: 'integer')]
    public int $thread_id = 0;

    #[Column(type: 'string')]
    public string $question = '';

    #[Column(type: 'boolean')]
    public bool $is_multiple_choice = false;

    #[Column(type: 'boolean')]
    public bool $is_closed = false;

    #[Column(type: 'string', nullable: true)]
    public ?string $expires_at = null;

    #[Column(type: 'string')]
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}

