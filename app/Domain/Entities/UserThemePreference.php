<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class UserThemePreference
{
    public ?int $id = null;
    public int $user_id = 0;
    public string $tenant_id = 'default';
    public string $theme_name = 'default';
    public string $preferences = '{}';
    public int $version = 1;
    public string $created_at = '';
    public string $updated_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = date('Y-m-d H:i:s');
    }
}
