<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class SystemSetting
{
    public string $key_name = '';
    public string $value_text = '';
    public string $updated_at = '';

    public function __construct()
    {
        $this->updated_at = date('Y-m-d H:i:s');
    }
}
