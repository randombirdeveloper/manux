<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class SecurityLoginAttempt
{
    public ?int $id = null;
    public string $email_hash = '';
    public string $ip_address = '';
    public ?int $user_id = null;
    public ?string $country = null;
    public ?string $city = null;
    public ?string $location_country = null;
    public ?string $location_city = null;
    public int $was_successful = 0;
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}
