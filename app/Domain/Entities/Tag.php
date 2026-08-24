<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Database\Attributes\Column;
use App\Database\Attributes\Entity;
use App\Database\Attributes\PrimaryKey;

#[Entity(table: 'tags')]
class Tag
{
    #[PrimaryKey(strategy: 'auto')]
    public ?int $id = null;

    #[Column(type: 'string')]
    public string $name = '';

    #[Column(type: 'string')]
    public string $slug = '';

    #[Column(type: 'string')]
    public string $color = '#3b82f6';

    #[Column(type: 'string')]
    public string $icon = 'tag';

    #[Column(type: 'integer')]
    public int $thread_count = 0;

    #[Column(type: 'string')]
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}

