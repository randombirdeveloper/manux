<?php

declare(strict_types=1);

namespace App\Plugins\AiAssistantPlugin\Services;

use RuntimeException;

final class DeepSeekProvider extends AbstractHttpAiProvider
{
    public function summarize(string $content): string
    {
        return $this->complete(__('plugins.ai_assistant.summary_prompt', ['content' => $content]));
    }

    protected function complete(string $prompt): string
    {
        $response = $this->http->request(
            'POST',
            (string)($this->config['endpoint'] ?? 'https://api.deepseek.com/chat/completions'),
            ['Authorization: Bearer ' . $this->requireValue('api_key'), 'Content-Type: application/json'],
            json_encode([
                'model' => (string)($this->config['model'] ?? 'deepseek-chat'),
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
