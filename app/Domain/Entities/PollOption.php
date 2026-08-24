<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Database\Attributes\Column;
use App\Database\Attributes\Entity;
use App\Database\Attributes\PrimaryKey;

#[Entity(table: 'poll_options')]
class PollOption
{
    #[PrimaryKey(strategy: 'auto')]
    public ?int $id = null;

    #[Column(type: 'integer')]
    public int $poll_id = 0;

    #[Column(type: 'string')]
    public string $option_text = '';

    #[Column(type: 'integer')]
    public int $vote_count = 0;

    #[Column(type: 'integer')]
    public int $votes_count = 0;
}

