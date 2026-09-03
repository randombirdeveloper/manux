<?php

declare(strict_types=1);

namespace App\Plugins\ReputationStorePlugin\Entities;

final class ReputationPurchase
{
    public ?int $id = null;
    public int $user_id = 0;
    public int $item_id = 0;
    public int $cost = 0;
    public string $item_type = '';
    public string $config_json = '{}';
    public ?string $expires_at = null;
    public string $purchased_at = '';

    public function __construct()
    {
        $this->purchased_at = date('Y-m-d H:i:s');
    }
}
