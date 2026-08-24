<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Database\Attributes\Column;
use App\Database\Attributes\Entity;
use App\Database\Attributes\PrimaryKey;
use App\Database\Attributes\SoftDeletable;

#[Entity(table: 'posts')]
#[SoftDeletable]
class Post
{
    #[PrimaryKey(strategy: 'auto')]
    public ?int $id = null;

    #[Column(type: 'integer')]
    public int $thread_id = 0;

    #[Column(type: 'integer')]
    public int $user_id = 0;

    #[Column(type: 'string')]
    public string $content = '';

    #[Column(type: 'boolean')]
    public bool $is_solution = false;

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

    public function getContent(): string
    {
        return $this->content;
    }

    public function setContent(string $content): self
    {
        $this->content = $content;
        return $this;
    }

    public function getIsSolution(): bool
    {
        return $this->is_solution;
    }

    public function setIsSolution(bool $is_solution): self
    {
        $this->is_solution = $is_solution;
        return $this;
    }
}

