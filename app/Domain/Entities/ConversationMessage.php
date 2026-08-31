<?php

declare(strict_types=1);

namespace App\Domain\Entities;
class ConversationMessage
{
    public ?int $id = null;
    public int $conversation_id = 0;
    public int $sender_id = 0;
    public string $message = '';
    public bool $is_read = false;
    public ?string $read_at = null;
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}

