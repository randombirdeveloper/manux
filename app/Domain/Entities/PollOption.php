<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class PollOption
{
    public ?int $id = null;
    public int $poll_id = 0;
    public string $option_text = '';
    public int $votes_count = 0;
}
