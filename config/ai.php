<?php

declare(strict_types=1);

return [
    'enabled' => filter_var($_ENV['AI_ASSISTANT_ENABLED'] ?? false, FILTER_VALIDATE_BOOL),
    'auto_tag_enabled' => filter_var($_ENV['AI_AUTO_TAG_ENABLED'] ?? false, FILTER_VALIDATE_BOOL),
    'provider' => $_ENV['AI_PROVIDER'] ?? 'ollama',
    'providers' => [
        'openai' => [
            'api_key' => $_ENV['OPENAI_API_KEY'] ?? '',
            'endpoint' => $_ENV['OPENAI_API_ENDPOINT'] ?? 'https://api.openai.com/v1/chat/completions',
            'model' => $_ENV['OPENAI_MODEL'] ?? 'gpt-4o-mini',
        ],
        'claude' => [
            'api_key' => $_ENV['ANTHROPIC_API_KEY'] ?? '',
            'endpoint' => $_ENV['ANTHROPIC_API_ENDPOINT'] ?? 'https://api.anthropic.com/v1/messages',
            'model' => $_ENV['ANTHROPIC_MODEL'] ?? 'claude-3-5-haiku-latest',
        ],
        'ollama' => [
            'endpoint' => $_ENV['OLLAMA_ENDPOINT'] ?? 'http://127.0.0.1:11434/api/generate',
            'model' => $_ENV['OLLAMA_MODEL'] ?? 'llama3.2',
        ],
        'local' => [
            'max_sentences' => (int)($_ENV['AI_LOCAL_MAX_SENTENCES'] ?? 3),
        ],
    ],
];
