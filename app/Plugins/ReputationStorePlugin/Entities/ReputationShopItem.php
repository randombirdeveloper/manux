<?php

declare(strict_types=1);

namespace App\Plugins\ReputationStorePlugin\Entities;

final class ReputationShopItem
{
    public ?int $id = null;
    public string $name = '';
    public string $type = '';
    public int $cost = 0;
    public string $config_json = '{}';
    public bool $is_active = true;
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}
