<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Seo\SeoManager;
use App\Webhooks\WebhookDispatcher;

class WebhooksModerationSeoTest extends TestCase
{
    public function testWebhookSignatureGenerationAndVerification(): void
    {
        $payload = json_encode(['event' => 'user.registered', 'user_id' => 42]);
        $secret = 'whsec_secret12345';

        $signature = WebhookDispatcher::generateSignature($payload, $secret);
        $this->assertNotEmpty($signature);

        $isValid = WebhookDispatcher::verifySignature($payload, $signature, $secret);
        $this->assertTrue($isValid, 'Valid webhook signature must be verified');

        $isInvalid = WebhookDispatcher::verifySignature($payload, 'invalid_sig', $secret);
        $this->assertFalse($isInvalid, 'Invalid webhook signature must fail verification');
    }

    public function testSeoManagerMetaAndSchemaLd(): void
    {
        $seo = new SeoManager();
        $tags = $seo->renderTags('Enterprise PHP DDD', 'Building scalable forum framework', '/threads/ddd');

        $this->assertStringContainsString('<title>Enterprise PHP DDD', $tags);
        $this->assertStringContainsString('<meta property="og:title"', $tags);
        $this->assertStringContainsString('<meta name="description"', $tags);
    }
}
