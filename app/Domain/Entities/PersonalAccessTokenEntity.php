<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class PersonalAccessTokenEntity
{
    public ?int $id = null;
    public ?int $tenant_id = null;
    public int $user_id = 0;
    public string $name = '';
    public string $token_hash = '';
    public string $abilities_json = '[]';
    public ?string $last_used_at = null;
    public ?string $expires_at = null;
    public ?string $revoked_at = null;
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}
