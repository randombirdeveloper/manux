<?php

declare(strict_types=1);

namespace App\Plugins\ProfileDecorationPlugin\Entities;

class AvatarFrame
{
    public ?int $id = null;
    public string $name = '';
    public string $asset_path = '';
    public ?string $css_class = null;
    public int $min_reputation = 0;
    public ?int $role_id = null;
    public bool $is_active = true;
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}
