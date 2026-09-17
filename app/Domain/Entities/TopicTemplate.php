<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class TopicTemplate
{
    public ?int $id = null;
    public string $tenant_id = 'default';
    public ?int $category_id = null;
    public string $type = 'discussion';
    public string $title = '';
    public string $template_content = '';
    public int $is_default = 0;
    public string $created_at = '';
    public string $updated_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = date('Y-m-d H:i:s');
    }
}
