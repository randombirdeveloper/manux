<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class MediaPreset
{
    public ?int $id = null;
    public string $type = 'avatar';
    public string $slug = '';
    public string $title = '';
    public string $category = 'other';
    public string $image_path = '';
    public int $is_active = 1;
    public string $created_at = '';
    public string $updated_at = '';

    public function __construct()
    {
        $now = date('Y-m-d H:i:s');
        $this->created_at = $now;
        $this->updated_at = $now;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'slug' => $this->slug,
            'title' => $this->title,
            'name' => $this->title,
            'category' => $this->category,
            'image_path' => $this->image_path,
            'url' => $this->image_path,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
