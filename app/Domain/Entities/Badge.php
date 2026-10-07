<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class Badge
{
    public ?int $id = null;
    public string $name = '';
    public string $description = '';
    public string $icon = 'award';
    public int $min_reputation = 100;
    public bool $is_active = true;
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}
