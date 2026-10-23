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

    protected function validateEndpointUrl(string $url, bool $allowLoopback = false): string
    {
        $trimmed = trim($url);
        $parts = parse_url($trimmed);
        $scheme = strtolower((string)($parts['scheme'] ?? ''));
        $host = strtolower((string)($parts['host'] ?? ''));
        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new RuntimeException(__('errors.ai_configuration_missing'));
        }
        if ($host === '169.254.169.254' || $host === 'metadata.google.internal' || str_starts_with($host, '169.254.')) {
            throw new RuntimeException(__('errors.ai_configuration_missing'));
        }
        if (!$allowLoopback) {
            if (in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true)) {
                throw new RuntimeException(__('errors.ai_configuration_missing'));
            }
            if (filter_var($host, FILTER_VALIDATE_IP) !== false && filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                throw new RuntimeException(__('errors.ai_configuration_missing'));
            }
        }
        return $trimmed;
    }

    abstract protected function complete(string $prompt): string;
}
