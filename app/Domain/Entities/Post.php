<?php

declare(strict_types=1);

namespace App\Domain\Entities;
class Post
{
    public ?int $id = null;
    public int $thread_id = 0;
    public int $user_id = 0;
    public string $content = '';
    public bool $is_solution = false;
    public string $created_at = '';
    public string $updated_at = '';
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

