<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class ModerationAction
{
    public ?int $id = null;
    public string $tenant_id = 'default';
    public int $report_id = 0;
    public int $moderator_id = 0;
    public string $action_type = 'note';
    public ?string $note = null;
    public int $revision = 1;
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}
