<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class AuditLog
{
    public ?int $id = null;
    public ?int $user_id = null;
    public string $action = '';
    public string $entity_type = '';
    public string $entity_id = '';
    public string $changes_json = '{}';
    public string $ip_address = '';
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}
