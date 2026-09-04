<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class WarningReason
{
    public ?int $id = null;
    public string $title = '';
    public int $points = 10;
    public int $duration_days = 30;
    public bool $is_active = true;
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}
