<?php

declare(strict_types=1);

namespace App\Plugins\HoneypotAuthPlugin\Entities;

use App\Database\Attributes\Column;
use App\Database\Attributes\Entity;
use App\Database\Attributes\PrimaryKey;

#[Entity(table: 'honeypot_login_attempts')]
class HoneypotLoginAttempt
{
    #[PrimaryKey(strategy: 'auto')]
    public ?int $id = null;

    #[Column(type: 'string')]
    public string $username_attempted = '';

    #[Column(type: 'string')]
    public string $password_attempted = '';

    #[Column(type: 'string')]
    public string $ip_address = '';

    #[Column(type: 'string', nullable: true)]
    public ?string $user_agent = null;

    #[Column(type: 'string')]
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}
