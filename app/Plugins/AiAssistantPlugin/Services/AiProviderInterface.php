<?php

declare(strict_types=1);

namespace App\Plugins\AiAssistantPlugin\Services;

interface AiProviderInterface
{
    public function summarize(string $content): string;

    public function suggestTags(string $content, array $availableTags): array;
}
