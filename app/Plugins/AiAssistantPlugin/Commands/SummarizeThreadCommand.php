<?php

declare(strict_types=1);

namespace App\Plugins\AiAssistantPlugin\Commands;

use App\Shared\Application\Bus\CommandInterface;

final class SummarizeThreadCommand implements CommandInterface
{
    public function __construct(
        public int $thread_id,
        public int $user_id
    ) {
    }
}
