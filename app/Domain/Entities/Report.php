<?php

declare(strict_types=1);

namespace App\Domain\Entities;
class Report
{
    public ?int $id = null;
    public int $reporter_id = 0;
    public string $target_type = 'post';
    public int $target_id = 0;
    public string $reason = '';
    public string $status = 'pending';
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}

