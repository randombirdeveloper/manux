<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Moderation\ModerationEngine;
use App\Seo\SeoManager;
use App\Webhooks\WebhookDispatcher;

class WebhooksModerationSeoTest
{
    public function testWebhookSignatureGenerationAndVerification(): void
    {
        $payload = json_encode(['event' => 'thread.created', 'id' => 42]);
        $secret = 'super_secret_webhook_key';

        $sig = WebhookDispatcher::generateSignature($payload, $secret);

        if (!WebhookDispatcher::verifySignature($payload, $sig, $secret)) {
            throw new \Exception('WebhookDispatcher signature verification failed');
        }

        if (WebhookDispatcher::verifySignature($payload, $sig, 'wrong_secret')) {
            throw new \Exception('WebhookDispatcher accepted invalid signature with wrong secret');
        }
    }

    public function testModerationEngineInspectionAndSanitizing(): void
    {
        $moderation = new ModerationEngine(['casino', 'spam']);
        $inspection = $moderation->inspectText('Check out this casino offer');

        if (!$inspection['is_flagged'] || !in_array('casino', $inspection['matches'], true)) {
            throw new \Exception('ModerationEngine failed to flag banned keyword');
        }

        $clean = $moderation->sanitizeText('Stop sending spam');
        if (str_contains($clean, 'spam')) {
            throw new \Exception('ModerationEngine failed to replace banned word');
        }
    }

    public function testSeoManagerMetaAndSchemaLd(): void
    {
        $seo = new SeoManager();
        $tags = $seo->renderTags('Enterprise PHP DDD', 'Building scalable forum framework', '/threads/ddd');

        if (!str_contains($tags, '<title>Enterprise PHP DDD - Enterprise Forum</title>')) {
            throw new \Exception('SeoManager failed to render page title');
        }

        if (!str_contains($tags, '<meta property="og:title"')) {
            throw new \Exception('SeoManager failed to render OpenGraph meta tags');
        }

        $jsonLd = $seo->renderSchemaJsonLd('DDD Architecture', 'Discussion on DDD', 'John Doe', '2026-08-23');
        if (!str_contains($jsonLd, '"@type": "DiscussionForumPosting"')) {
            throw new \Exception('SeoManager failed to render Schema.org JSON-LD structured data');
        }
    }
}
