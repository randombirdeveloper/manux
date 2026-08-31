<?php

declare(strict_types=1);

namespace App\Domain\Entities;
class Webhook
{
    public ?int $id = null;
    public string $event = '';
    public string $target_url = '';
    public string $secret = '';
    public string $status = 'active';
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}
