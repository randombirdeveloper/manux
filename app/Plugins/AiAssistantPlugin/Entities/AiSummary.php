<?php

declare(strict_types=1);

namespace App\Plugins\AiAssistantPlugin\Entities;

final class AiSummary
{
    public ?int $id = null;
    public int $thread_id = 0;
    public int $requested_by = 0;
    public string $provider = '';
    public string $model = '';
    public string $summary = '';
    public string $created_at = '';
    public string $updated_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = $this->created_at;
    }
}
