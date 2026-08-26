<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Database\Attributes\Column;
use App\Database\Attributes\Entity;
use App\Database\Attributes\PrimaryKey;
use App\Database\Attributes\SoftDeletable;
use App\Database\Attributes\Version;

#[Entity(table: 'threads')]
#[SoftDeletable]
class Thread
{
    #[PrimaryKey(strategy: 'auto')]
    public ?int $id = null;

    #[Column(type: 'integer')]
    public int $category_id = 0;

    #[Column(type: 'integer')]
    public int $user_id = 0;

    #[Column(type: 'string')]
    public string $title = '';

    #[Column(type: 'string')]
    public string $slug = '';

    public string $content = '';

    #[Column(type: 'boolean')]
    public bool $is_locked = false;

    #[Column(type: 'boolean')]
    public bool $is_pinned = false;

    #[Column(type: 'integer')]
    public int $views = 0;

    #[Column(type: 'string')]
    public string $created_at = '';

    #[Column(type: 'string')]
    public string $updated_at = '';

    #[Column(type: 'string', nullable: true)]
    public ?string $deleted_at = null;

    #[Version]
    public int $version = 1;

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = date('Y-m-d H:i:s');
    }

    public function getIsLocked(): bool
    {
        return $this->is_locked;
    }

    public function setIsLocked(bool $is_locked): self
    {
        $this->is_locked = $is_locked;
        return $this;
    }

    public function getDeletedAt(): ?string
    {
        return $this->deleted_at;
    }

    public function setDeletedAt(?string $deleted_at): self
    {
        $this->deleted_at = $deleted_at;
        return $this;
    }
}

