<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class Tenant
{
    public ?int $id = null;
    public string $slug = '';
    public string $name = '';
    public string $status = 'active';
    public ?string $created_at = null;
    public ?string $updated_at = null;

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = date('Y-m-d H:i:s');
    }
}
