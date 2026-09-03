<?php

declare(strict_types=1);

namespace App\Plugins\AiAssistantPlugin\Services;

use RuntimeException;

final class OllamaProvider extends AbstractHttpAiProvider
{
    public function summarize(string $content): string
    {
        return $this->complete(__('plugins.ai_assistant.summary_prompt', ['content' => $content]));
    }

    protected function complete(string $prompt): string
    {
        $response = $this->http->request(
            'POST',
            (string)($this->config['endpoint'] ?? 'http://127.0.0.1:11434/api/generate'),
            ['Content-Type: application/json'],
            json_encode([
                'model' => (string)($this->config['model'] ?? 'llama3.2'),
                'prompt' => $prompt,
                'stream' => false,
            ], JSON_THROW_ON_ERROR),
            60
        );
        $payload = json_decode($response->body, true);
        $content = is_array($payload) ? (string)($payload['response'] ?? '') : '';
        if (!$response->isSuccessful() || $content === '') {
            throw new RuntimeException(__('errors.ai_request_failed'));
        }
        return trim($content);
    }
}
