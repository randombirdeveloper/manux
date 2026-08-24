<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Database\Attributes\Column;
use App\Database\Attributes\Entity;
use App\Database\Attributes\PrimaryKey;

#[Entity(table: 'conversation_messages')]
class ConversationMessage
{
    #[PrimaryKey(strategy: 'auto')]
    public ?int $id = null;

    #[Column(type: 'integer')]
    public int $conversation_id = 0;

    #[Column(type: 'integer')]
    public int $sender_id = 0;

    #[Column(type: 'string')]
    public string $message = '';

    #[Column(type: 'boolean')]
    public bool $is_read = false;

    #[Column(type: 'string')]
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}

