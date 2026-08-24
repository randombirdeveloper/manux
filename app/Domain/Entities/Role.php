<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Database\Attributes\Column;
use App\Database\Attributes\Entity;
use App\Database\Attributes\PrimaryKey;

#[Entity(table: 'roles')]
class Role
{
    public const ROLE_ADMIN = 1;
    public const ROLE_MEMBER = 2;
    public const ROLE_MODERATOR = 3;

    #[PrimaryKey(strategy: 'auto')]
    public ?int $id = null;

    #[Column(type: 'string')]
    public string $name = '';

    #[Column(type: 'string')]
    public string $slug = '';

    #[Column(type: 'string', nullable: true)]
    public ?string $description = null;

    #[Column(type: 'string')]
    public string $created_at = '';

    #[Column(type: 'string')]
    public string $updated_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = date('Y-m-d H:i:s');
    }
}

