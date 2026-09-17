<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class CategoryModerator
{
    public ?int $id = null;
    public string $tenant_id = 'default';
    public int $user_id = 0;
    public int $category_id = 0;
    public bool $include_descendants = false;
    public string $created_at = '';

    public function __construct(array $attributes = [])
    {
        foreach ($attributes as $key => $val) {
            if (property_exists($this, $key)) {
                $this->{$key} = $val;
            }
        }
        if (empty($this->created_at)) {
            $this->created_at = date('Y-m-d H:i:s');
        }
    }
}
