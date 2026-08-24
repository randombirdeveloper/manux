<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Database\Attributes\Column;
use App\Database\Attributes\Entity;
use App\Database\Attributes\PrimaryKey;

#[Entity(table: 'reports')]
class Report
{
    #[PrimaryKey(strategy: 'auto')]
    public ?int $id = null;

    #[Column(type: 'integer')]
    public int $reporter_id = 0;

    #[Column(type: 'string')]
    public string $target_type = 'post';

    #[Column(type: 'integer')]
    public int $target_id = 0;

    #[Column(type: 'string')]
    public string $reason = '';

    #[Column(type: 'string')]
    public string $status = 'pending';

    #[Column(type: 'string')]
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}

