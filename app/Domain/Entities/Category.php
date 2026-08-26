<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Database\Attributes\Column;
use App\Database\Attributes\Entity;
use App\Database\Attributes\PrimaryKey;
use App\Database\Attributes\SoftDeletable;
use App\Database\Attributes\Translatable;
use App\Domain\TranslatableTrait;

#[Entity(table: 'categories')]
#[SoftDeletable]
class Category
{
    use TranslatableTrait;

    #[PrimaryKey(strategy: 'auto')]
    public ?int $id = null;

    #[Column(type: 'string')]
    #[Translatable]
    public string $name = '';

    #[Column(type: 'string')]
    public string $slug = '';

    #[Column(type: 'string', nullable: true)]
    #[Translatable]
    public ?string $description = null;

    #[Column(type: 'integer', nullable: true)]
    public ?int $parent_id = null;

    #[Column(type: 'string', nullable: true)]
    public ?string $icon = 'fa-folder';

    #[Column(type: 'string')]
    public string $icon_type = 'emoji';

    #[Column(type: 'string')]
    public string $layout_type = 'large';

    #[Column(type: 'integer')]
    public int $order_position = 0;

    #[Column(type: 'string')]
    public string $created_at = '';

    #[Column(type: 'string')]
    public string $updated_at = '';

    #[Column(type: 'string', nullable: true)]
    public ?string $deleted_at = null;

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = date('Y-m-d H:i:s');
    }
}

