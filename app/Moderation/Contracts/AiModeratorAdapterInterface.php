<?php

declare(strict_types=1);

namespace App\Moderation\Contracts;

use App\Moderation\DTO\ModerationVerdict;

interface AiModeratorAdapterInterface
{
    public function moderate(string $text, string $locale = 'en', array $context = []): ModerationVerdict;
}
