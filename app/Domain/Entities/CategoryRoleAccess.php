<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class CategoryRoleAccess
{
    public ?int $id = null;
    public int $category_id = 0;
    public string $role = '';
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}
