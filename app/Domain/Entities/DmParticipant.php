<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class DmParticipant
{
    public int $conversation_id = 0;
    public int $user_id = 0;
    public int $is_typing = 0;
    public ?string $last_typing_at = null;
    public ?int $last_seen_message_id = null;
}
