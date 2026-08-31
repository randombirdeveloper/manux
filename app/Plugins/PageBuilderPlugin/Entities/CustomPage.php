<?php

declare(strict_types=1);

namespace App\Plugins\PageBuilderPlugin\Entities;

class CustomPage
{
    public ?int $id = null;
    public string $title = '';
    public string $slug = '';
    public ?string $content_json = '[]';
    public ?string $layout_data = '[]';
    public ?string $meta_title = null;
    public ?string $meta_description = null;
    public ?string $meta_keywords = null;
    public bool $is_published = true;
    public string $created_at = '';
    public string $updated_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = date('Y-m-d H:i:s');
    }
}
