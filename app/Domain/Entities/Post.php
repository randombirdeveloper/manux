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
    public ?string $author_name = null;
    public bool $is_wiki = false;
    public bool $wiki_locked = false;
    public ?int $last_edited_by = null;
    public int $version = 1;
    public string $content_format = 'legacy_auto';
    public int $position = 0;
    public ?string $thread_title = null;
    public ?string $thread_slug = null;

    public function __construct(array $attributes = [])
    {
        foreach ($attributes as $key => $val) {
            if (property_exists($this, $key)) {
                if (in_array($key, ['is_solution', 'is_wiki', 'wiki_locked'], true) && $val !== null) {
                    $this->{$key} = (bool)$val;
                } elseif (in_array($key, ['id', 'thread_id', 'user_id', 'last_edited_by', 'version', 'position'], true) && $val !== null) {
                    $this->{$key} = (int)$val;
                } else {
                    $this->{$key} = $val;
                }
            }
        }
        if (empty($this->created_at)) {
            $this->created_at = date('Y-m-d H:i:s');
        }
        if (empty($this->updated_at)) {
            $this->updated_at = date('Y-m-d H:i:s');
        }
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
