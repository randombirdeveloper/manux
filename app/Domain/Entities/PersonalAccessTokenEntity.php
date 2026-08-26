<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Database\Attributes\Column;
use App\Database\Attributes\Entity;
use App\Database\Attributes\PrimaryKey;

#[Entity(table: 'personal_access_tokens')]
class PersonalAccessTokenEntity
{
    #[PrimaryKey(strategy: 'auto')]
    public ?int $id = null;

    #[Column(type: 'integer')]
    public int $tokenable_id = 0;

    public int $user_id = 0;

    #[Column(type: 'string')]
    public string $name = '';

    #[Column(type: 'string')]
    public string $token = '';

    #[Column(type: 'string', nullable: true)]
    public ?string $abilities = null;

    #[Column(type: 'string', nullable: true)]
    public ?string $last_used_at = null;

    #[Column(type: 'string')]
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}

