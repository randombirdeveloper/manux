<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Shared\Application\Bus\CommandInterface;

final class RecordThreadViewCommand implements CommandInterface
{
    public function __construct(public int $thread_id)
    {
    }
}
