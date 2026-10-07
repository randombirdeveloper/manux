<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class FailedJob
{
    public ?int $id = null;
    public string $queue = '';
    public string $payload = '';
    public string $exception = '';
    public string $failed_at = '';

    public function __construct()
    {
        $this->failed_at = date('Y-m-d H:i:s');
    }
}
