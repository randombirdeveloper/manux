<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class SiteSeoSetting
{
    public ?int $id = null;
    public string $page_identifier = '';
    public ?string $meta_title = null;
    public ?string $meta_description = null;
    public ?string $meta_keywords = null;
    public ?string $og_title = null;
    public ?string $og_description = null;
    public ?string $og_image = null;
    public string $og_type = 'website';
    public string $twitter_card = 'summary_large_image';
    public ?string $canonical_url = null;
    public string $robots = 'index, follow';
    public ?string $structured_data = null;
    public string $created_at = '';
    public string $updated_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = $this->created_at;
    }
}
