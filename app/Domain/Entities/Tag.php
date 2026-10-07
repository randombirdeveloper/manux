<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class Tag
{
    public ?int $id = null;
    public string $name = '';
    public string $slug = '';
    public string $color = '#3b82f6';
    public string $icon = 'tag';
    public int $thread_count = 0;
    public bool $is_active = true;
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}
