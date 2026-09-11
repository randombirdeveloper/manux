<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class ReadPosition
{
    public ?int $id = null;
    public int $user_id = 0;
    public int $thread_id = 0;
    public string $tenant_id = 'default';
    public int $last_read_post_id = 0;
    public string $updated_at = '';

    public function __construct()
    {
        $this->updated_at = date('Y-m-d H:i:s');
    }
}
