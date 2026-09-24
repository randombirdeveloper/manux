<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class DmMessage
{
    public ?int $id = null;
    public int $conversation_id = 0;
    public int $sender_id = 0;
    public string $body = '';
    public int $is_read = 0;
    public int $deleted = 0;
    public ?string $deleted_at = null;
    public ?int $deleted_by = null;
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}
