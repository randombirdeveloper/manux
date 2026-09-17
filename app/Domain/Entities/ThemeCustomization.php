<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class ThemeCustomization
{
    public ?int $id = null;
    public string $theme_name = '';
    public string $scope = 'tokens';
    public string $section = '';
    public string $key_name = '';
    public string $value_text = '';
    public string $tenant_id = 'default';
    public int $version = 1;
    public string $created_at = '';
    public string $updated_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = date('Y-m-d H:i:s');
    }
}
