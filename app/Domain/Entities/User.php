<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Database\Attributes\Column;
use App\Database\Attributes\Entity;
use App\Database\Attributes\PrimaryKey;
use App\Database\Attributes\SoftDeletable;
use App\Database\Attributes\Version;

#[Entity(table: 'users')]
#[SoftDeletable]
class User
{
    #[PrimaryKey(strategy: 'auto')]
    public ?int $id = null;

    #[Column(type: 'string')]
    public string $username = '';

    #[Column(type: 'string')]
    public string $email = '';

    #[Column(type: 'string')]
    public string $password_hash = '';

    #[Column(type: 'integer')]
    public int $role_id = 2;

    public int $reputation = 0;

    #[Column(type: 'boolean')]
    public bool $is_active = true;

    #[Column(type: 'boolean')]
    public bool $demo_user = false;

    #[Column(type: 'string', nullable: true)]
    public ?string $two_factor_secret = null;

    #[Column(type: 'string')]
    public string $created_at = '';

    #[Column(type: 'string')]
    public string $updated_at = '';

    #[Column(type: 'string', nullable: true)]
    public ?string $deleted_at = null;

    #[Version]
    public int $version = 1;

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = date('Y-m-d H:i:s');
    }
}

