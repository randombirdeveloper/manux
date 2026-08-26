<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Database\Attributes\Column;
use App\Database\Attributes\Entity;
use App\Database\Attributes\PrimaryKey;

#[Entity(table: 'audit_logs')]
class AuditLog
{
    #[PrimaryKey(strategy: 'auto')]
    public ?int $id = null;

    #[Column(type: 'integer', nullable: true)]
    public ?int $user_id = null;

    #[Column(type: 'string')]
    public string $action = '';

    #[Column(type: 'string')]
    public string $entity_type = '';

    #[Column(type: 'string')]
    public string $entity_id = '';

    #[Column(type: 'string')]
    public string $changes_json = '{}';

    #[Column(type: 'string')]
    public string $ip_address = '';

    #[Column(type: 'string')]
    public string $created_at = '';

    public mixed $details = null;

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}

