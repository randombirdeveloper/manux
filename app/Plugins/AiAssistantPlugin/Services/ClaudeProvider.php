<?php

declare(strict_types=1);

namespace App\Plugins\AiAssistantPlugin\Services;

use RuntimeException;

final class ClaudeProvider extends AbstractHttpAiProvider
{
    public function summarize(string $content): string
    {
        return $this->complete(__('plugins.ai_assistant.summary_prompt', ['content' => $content]));
    }

    protected function complete(string $prompt): string
    {
        $response = $this->http->request(
            'POST',
            (string)($this->config['endpoint'] ?? 'https://api.anthropic.com/v1/messages'),
            ['x-api-key: ' . $this->requireValue('api_key'), 'anthropic-version: 2023-06-01', 'Content-Type: application/json'],
            json_encode([
                'model' => (string)($this->config['model'] ?? 'claude-3-5-haiku-latest'),
                'max_tokens' => 1200,
                'messages' => [['role' => 'user', 'content' => $prompt]],
            ], JSON_THROW_ON_ERROR),
            45
        );
        $payload = json_decode($response->body, true);
        $content = is_array($payload) ? (string)($payload['content'][0]['text'] ?? '') : '';
        if (!$response->isSuccessful() || $content === '') {
            throw new RuntimeException(__('errors.ai_request_failed'));
        }
        return trim($content);
    }
}
