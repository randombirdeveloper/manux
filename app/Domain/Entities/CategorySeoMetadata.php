<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class CategorySeoMetadata
{
    public ?int $id = null;
    public int $category_id = 0;
    public ?string $meta_title = null;
    public ?string $meta_description = null;
    public ?string $meta_keywords = null;
    public ?string $canonical_url = null;
    public ?string $og_image = null;
    public ?string $robots_control = 'index, follow';
    public string $created_at = '';
    public string $updated_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = $this->created_at;
    }
}
