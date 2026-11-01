<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Config;
use App\Domain\Enums\ReactionType;
use App\Modules\Engagement\Domain\Repository\PostReactionRepositoryInterface;
use App\Http\Controllers\Api\V1\PostReactionApiController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use PHPUnit\Framework\TestCase;

final class ReactionTypeExtensibleTest extends TestCase
{
    protected function tearDown(): void
    {
        Config::set('features.reactions.custom_types', []);
        Config::set('features.reactions.emoji_map', []);
        parent::tearDown();
    }

    public function testDefaultReactionTypesAreValid(): void
    {
        self::assertTrue(ReactionType::isValid('like'));
        self::assertTrue(ReactionType::isValid('love'));
        self::assertTrue(ReactionType::isValid('celebrate'));
        self::assertFalse(ReactionType::isValid('unknown_reaction'));
    }

    public function testCustomExpandableReactionTypesAreRecognized(): void
    {
        Config::set('features.reactions.custom_types', ['rocket', 'fire']);
        Config::set('features.reactions.emoji_map', ['rocket' => '🚀', 'fire' => '🔥']);

        self::assertTrue(ReactionType::isValid('rocket'));
        self::assertTrue(ReactionType::isValid('fire'));
        self::assertContains('rocket', ReactionType::values());
        self::assertContains('fire', ReactionType::values());

        $map = ReactionType::getEmojiMap();
        self::assertSame('🚀', $map['rocket']);
        self::assertSame('🔥', $map['fire']);
        self::assertSame('👍', $map['like']);
    }

    public function testAvailableEndpointReturnsConfiguredReactions(): void
    {
        Config::set('features.reactions.custom_types', ['heart_eyes']);
        Config::set('features.reactions.emoji_map', ['heart_eyes' => '😍']);

        $mockRepo = $this->createMock(PostReactionRepositoryInterface::class);
        $controller = new PostReactionApiController($mockRepo, new Translator());

        $request = new Psr7Request('GET', '/api/v1/reactions/available');
        $response = $controller->available($request);

        self::assertSame(200, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        $data = $body['data'] ?? $body;
        self::assertContains('heart_eyes', $data['types']);
        self::assertSame('😍', $data['emoji_map']['heart_eyes']);
    }
}
