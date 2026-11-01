<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins\AiAssistant;

use App\Application\Data\HttpResponse;
use App\Plugins\AiAssistantPlugin\Services\ClaudeProvider;
use App\Plugins\AiAssistantPlugin\Services\OllamaProvider;
use App\Plugins\AiAssistantPlugin\Services\OpenAiProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Fixtures\HttpClientFake;

final class AiProvidersTest extends TestCase
{
    private HttpClientFake $http;

    protected function setUp(): void
    {
        $this->http = new HttpClientFake();
    }

    public function testOpenAiProviderFormatsPayloadAndParsesResponse(): void
    {
        $this->http->queueResponse(200, json_encode([
            'choices' => [
                ['message' => ['content' => 'OpenAI Generated Summary']],
            ],
        ], JSON_THROW_ON_ERROR));

        $provider = new OpenAiProvider($this->http, [
            'api_key' => 'sk-test-openai-key-12345',
            'model' => 'gpt-4o-mini',
        ]);

        $summary = $provider->summarize('Sample thread text content');

        self::assertSame('OpenAI Generated Summary', $summary);

        $last = $this->http->lastRequest();
        self::assertNotNull($last);
        self::assertSame('POST', $last['method']);
        self::assertSame('https://api.openai.com/v1/chat/completions', $last['url']);
        self::assertContains('Authorization: Bearer sk-test-openai-key-12345', $last['headers']);
        self::assertStringContainsString('"model":"gpt-4o-mini"', $last['body']);
    }

    public function testOpenAiThrowsExceptionWhenApiKeyMissing(): void
    {
        $provider = new OpenAiProvider($this->http, ['api_key' => '']);

        $this->expectException(RuntimeException::class);
        $provider->summarize('Any content');
    }

    public function testOpenAiThrowsExceptionOnNon200Response(): void
    {
        $this->http->queueResponse(500, '{"error":"Internal Server Error"}');
        $provider = new OpenAiProvider($this->http, ['api_key' => 'sk-valid-key']);

        $this->expectException(RuntimeException::class);
        $provider->summarize('Any content');
    }

    public function testClaudeProviderFormatsPayloadAndParsesResponse(): void
    {
        $this->http->queueResponse(200, json_encode([
            'content' => [
                ['text' => 'Claude Generated Summary'],
            ],
        ], JSON_THROW_ON_ERROR));

        $provider = new ClaudeProvider($this->http, [
            'api_key' => 'ant-api-test-key-123',
            'model' => 'claude-3-5-sonnet',
        ]);

        $summary = $provider->summarize('Sample thread text content');

        self::assertSame('Claude Generated Summary', $summary);

        $last = $this->http->lastRequest();
        self::assertNotNull($last);
        self::assertSame('POST', $last['method']);
        self::assertSame('https://api.anthropic.com/v1/messages', $last['url']);
        self::assertContains('x-api-key: ant-api-test-key-123', $last['headers']);
        self::assertContains('anthropic-version: 2023-06-01', $last['headers']);
        self::assertStringContainsString('"model":"claude-3-5-sonnet"', $last['body']);
    }

    public function testOllamaProviderFormatsPayloadAndParsesResponse(): void
    {
        $this->http->queueResponse(200, json_encode([
            'response' => 'Ollama Generated Summary',
        ], JSON_THROW_ON_ERROR));

        $provider = new OllamaProvider($this->http, [
            'endpoint' => 'http://localhost:11434/api/generate',
            'model' => 'llama3.2',
        ]);

        $summary = $provider->summarize('Sample thread text content');

        self::assertSame('Ollama Generated Summary', $summary);

        $last = $this->http->lastRequest();
        self::assertNotNull($last);
        self::assertSame('POST', $last['method']);
        self::assertSame('http://localhost:11434/api/generate', $last['url']);
        self::assertStringContainsString('"stream":false', $last['body']);
        self::assertStringContainsString('"model":"llama3.2"', $last['body']);
    }

    public function testSuggestTagsFiltersAvailableTagsAccurately(): void
    {
        $this->http->queueResponse(200, json_encode([
            'choices' => [
                ['message' => ['content' => 'php, architecture, non_existent_tag']],
            ],
        ], JSON_THROW_ON_ERROR));

        $provider = new OpenAiProvider($this->http, ['api_key' => 'sk-valid-key']);

        $suggested = $provider->suggestTags('Content regarding PHP architecture', ['php', 'architecture', 'devops', 'security']);

        self::assertSame(['php', 'architecture'], $suggested);
    }
}
