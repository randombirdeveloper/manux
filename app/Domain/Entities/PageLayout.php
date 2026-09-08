<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class PageLayout
{
    public ?int $id = null;
    public string $name = '';
    public string $slug = '';
    public string $theme = 'default';
    public string $page_type = 'home';
    public int $schema_version = 2;
    public string $route_pattern = '';
    public string $layout_data = '{}';
    public bool $is_active = true;
    public string $tenant_id = 'default';
    public string $created_at = '';
    public string $updated_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = date('Y-m-d H:i:s');
    }
}
