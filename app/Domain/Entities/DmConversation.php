<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class DmConversation
{
    public ?int $id = null;
    public string $title = '';
    public ?int $tenant_id = 0;
    public string $created_at = '';
    public string $updated_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = $this->created_at;
    }
}
