<?php

declare(strict_types=1);

namespace App\Plugins\AiAssistantPlugin\Services;

use RuntimeException;

final class OpenAiProvider extends AbstractHttpAiProvider
{
    public function summarize(string $content): string
    {
        return $this->complete(__('plugins.ai_assistant.summary_prompt', ['content' => $content]));
    }

    protected function complete(string $prompt): string
    {
        $endpoint = $this->validateEndpointUrl((string)($this->config['endpoint'] ?? 'https://api.openai.com/v1/chat/completions'), false);
        $response = $this->http->request(
            'POST',
            $endpoint,
            ['Authorization: Bearer ' . $this->requireValue('api_key'), 'Content-Type: application/json'],
            json_encode([
                'model' => (string)($this->config['model'] ?? 'gpt-4o-mini'),
                'messages' => [['role' => 'user', 'content' => $prompt]],
                'temperature' => 0.2,
            ], JSON_THROW_ON_ERROR),
            45
        );
        $payload = json_decode($response->body, true);
        $content = is_array($payload) ? (string)($payload['choices'][0]['message']['content'] ?? '') : '';
        if (!$response->isSuccessful() || $content === '') {
            throw new RuntimeException(__('errors.ai_request_failed'));
        }
        return trim($content);
    }
}
