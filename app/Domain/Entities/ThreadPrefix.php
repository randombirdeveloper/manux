<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class ThreadPrefix
{
    public ?int $id = null;
    public string $name = '';
    public string $slug = '';
    public ?string $icon = null;
    public string $bg_color = '#6366F1';
    public string $text_color = '#FFFFFF';
    public ?string $css_class = null;
    public bool $is_active = true;
    public bool $auto_lock = false;
    public bool $auto_pin = false;
    public int $order_num = 0;
    public string $created_at = '';
    public string $updated_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = date('Y-m-d H:i:s');
    }
}
