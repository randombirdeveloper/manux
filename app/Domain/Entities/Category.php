<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Domain\TranslatableTrait;
class Category
{
    use TranslatableTrait;
    public ?int $id = null;
    public string $name = '';
    public string $slug = '';
    public ?string $description = null;
    public ?int $parent_id = null;
    public ?string $icon = 'fa-folder';
    public ?string $image = null;
    public string $icon_type = 'emoji';
    public string $layout_type = 'large';
    public int $order_position = 0;
    public int $sort_order = 0;
    public int $depth = 0;
    public ?string $color = null;
    public string $access_type = 'whitelist';
    public bool $is_active = true;
    public bool $is_qa_mode = false;
    public bool $is_popular = false;
    public string $created_at = '';
    public string $updated_at = '';
    public ?string $deleted_at = null;

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = date('Y-m-d H:i:s');
    }
}

