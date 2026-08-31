<?php

declare(strict_types=1);

namespace App\Domain\Entities;

final class OAuthIdentity
{
    public ?int $id = null;
    public int $user_id = 0;
    public string $provider = '';
    public string $provider_user_id = '';
    public string $email = '';
    public string $created_at = '';
    public string $updated_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = date('Y-m-d H:i:s');
    }
}
