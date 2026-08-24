<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Database\Attributes\Column;
use App\Database\Attributes\Entity;
use App\Database\Attributes\PrimaryKey;

#[Entity(table: 'notifications')]
class NotificationEntity
{
    #[PrimaryKey(strategy: 'auto')]
    public ?int $id = null;

    #[Column(type: 'integer')]
    public int $user_id = 0;

    #[Column(type: 'string')]
    public string $type = '';

    #[Column(type: 'string')]
    public string $data = '{}';

    #[Column(type: 'string', nullable: true)]
    public ?string $read_at = null;

    #[Column(type: 'string')]
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}

