<?php

declare(strict_types=1);

namespace App\Plugins\AiAssistantPlugin\Commands;

final class SummarizeThreadCommand
{
    public function __construct(
        public int $thread_id,
        public int $user_id
    ) {
    }
}
