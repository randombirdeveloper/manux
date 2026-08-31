<?php

declare(strict_types=1);

namespace App\Domain\Entities;
class Poll
{
    public ?int $id = null;
    public int $thread_id = 0;
    public string $question = '';
    public bool $is_multiple_choice = false;
    public bool $is_closed = false;
    public ?string $expires_at = null;
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}

