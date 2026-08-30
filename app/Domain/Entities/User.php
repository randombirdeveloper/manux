<?php

declare(strict_types=1);

namespace App\Domain\Entities;
class User
{
    public ?int $id = null;
    public string $username = '';
    public string $email = '';
    public string $password_hash = '';
    public int $role_id = 2;
    public int $reputation = 0;
    public bool $is_active = true;
    public bool $demo_user = false;
    public ?string $two_factor_secret = null;
    public string $created_at = '';
    public string $updated_at = '';
    public ?string $banner_url = null;
    public ?int $avatar_frame_id = null;
    public ?string $deleted_at = null;
    public int $version = 1;

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = date('Y-m-d H:i:s');
    }
}

