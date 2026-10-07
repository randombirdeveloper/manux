<?php

declare(strict_types=1);

namespace App\Plugins\AiAssistantPlugin\Services;

use App\Application\Contracts\HttpClientInterface;
use RuntimeException;

abstract class AbstractHttpAiProvider implements AiProviderInterface
{
    public function __construct(
        protected readonly HttpClientInterface $http,
        protected readonly array $config
    ) {
    }

    public function suggestTags(string $content, array $availableTags): array
    {
        if ($availableTags === []) {
            return [];
        }

        $prompt = __('plugins.ai_assistant.tag_prompt', [
            'tags' => implode(', ', $availableTags),
            'content' => mb_substr($content, 0, 4000),
        ]);
        $response = $this->complete($prompt);
        $suggested = array_map('trim', explode(',', mb_strtolower($response)));

        return array_values(array_filter($availableTags, static fn (string $tag): bool => in_array(mb_strtolower($tag), $suggested, true)));
    }

    protected function requireValue(string $key): string
    {
        $value = trim((string)($this->config[$key] ?? ''));
        if ($value === '') {
            throw new RuntimeException(__('errors.ai_configuration_missing'));
        }
        return $value;
    }

    abstract protected function complete(string $prompt): string;
}
