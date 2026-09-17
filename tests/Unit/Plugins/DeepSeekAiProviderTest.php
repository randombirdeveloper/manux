<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins;

use App\Application\Contracts\HttpClientInterface;
use App\Application\Data\HttpResponse;
use App\Plugins\AiAssistantPlugin\Services\DeepSeekProvider;
use PHPUnit\Framework\TestCase;

final class DeepSeekAiProviderTest extends TestCase
{
    public function testSummarizeCallsDeepSeekApiWithCorrectPayload(): void
    {
        $mockHttp = $this->createMock(HttpClientInterface::class);
        $mockHttp->expects(self::once())
            ->method('request')
            ->with(
                'POST',
                'https://api.deepseek.com/chat/completions',
                self::callback(function ($headers) {
                    return in_array('Authorization: Bearer test-ds-key', $headers, true);
                }),
                self::callback(function ($body) {
                    $json = json_decode($body, true);
                    return isset($json['model']) && $json['model'] === 'deepseek-chat';
                }),
                45
            )
            ->willReturn(new HttpResponse(200, (string)json_encode([
                'choices' => [
                    [
                        'message' => [
                            'content' => 'This is a DeepSeek generated summary of the forum thread.',
                        ],
                    ],
                ],
            ]), ['content-type' => 'application/json']));

        $provider = new DeepSeekProvider($mockHttp, [
            'api_key' => 'test-ds-key',
            'model' => 'deepseek-chat',
        ]);

        $summary = $provider->summarize('Forum thread content to summarize');
        self::assertSame('This is a DeepSeek generated summary of the forum thread.', $summary);
    }
}
