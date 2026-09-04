<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class UserTwoFactorAuth
{
    public ?int $id = null;
    public int $user_id = 0;
    public string $secret = '';
    public ?string $recovery_codes = null;
    public bool $is_enabled = false;
    public ?string $confirmed_at = null;
    public string $created_at = '';
    public string $updated_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = $this->created_at;
    }
}
