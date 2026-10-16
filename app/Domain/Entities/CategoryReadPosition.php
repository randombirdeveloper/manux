<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class CategoryReadPosition
{
    public ?int $id = null;
    public int $user_id = 0;
    public int $category_id = 0;
    public string $tenant_id = 'default';
    public string $last_read_at = '';

    public function __construct(array $attributes = [])
    {
        foreach ($attributes as $key => $val) {
            if (property_exists($this, $key)) {
                if (in_array($key, ['id', 'user_id', 'category_id'], true) && $val !== null) {
                    $this->{$key} = (int)$val;
                } else {
                    $this->{$key} = $val;
                }
            }
        }
        if ($this->last_read_at === '') {
            $this->last_read_at = date('Y-m-d H:i:s');
        }
    }
}
