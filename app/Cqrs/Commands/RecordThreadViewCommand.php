<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

final class RecordThreadViewCommand
{
    public function __construct(public int $thread_id)
    {
    }
}
