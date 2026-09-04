<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class UserSecuritySession
{
    public ?int $id = null;
    public int $user_id = 0;
    public string $session_hash = '';
    public string $ip_address = '';
    public string $user_agent = '';
    public ?string $country = null;
    public ?string $city = null;
    public string $last_seen_at = '';
    public ?string $revoked_at = null;
    public string $created_at = '';
    public ?string $device_name = null;
    public ?string $location_city = null;

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->last_seen_at = $this->created_at;
    }
}
