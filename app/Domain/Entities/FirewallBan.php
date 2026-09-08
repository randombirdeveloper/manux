<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class FirewallBan
{
    public ?int $id = null;
    public string $ip_address = '';
    public string $reason = '';
    public ?string $expires_at = null;
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}
