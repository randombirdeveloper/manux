<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class RoleTranslation
{
    public ?int $id = null;
    public int $role_id = 0;
    public string $locale = 'en';
    public string $name = '';
    public ?string $description = null;
    public ?string $badge_text = null;
    public string $created_at = '';
    public string $updated_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = date('Y-m-d H:i:s');
    }
}
