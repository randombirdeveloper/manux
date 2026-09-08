<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class TranslationOverride
{
    public ?int $id = null;
    public string $tenant_id = 'default';
    public string $theme_name = 'default';
    public string $locale = 'en';
    public string $translation_key = '';
    public string $value_text = '';
    public ?int $created_by = null;
    public ?int $updated_by = null;
    public int $version = 1;
    public string $created_at = '';
    public string $updated_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = date('Y-m-d H:i:s');
    }
}
