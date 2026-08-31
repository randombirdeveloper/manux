<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Enums\SocialPlatform;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class SocialPlatformEnumTest extends TestCase
{
    public function testSocialPlatformCasesAndProperties(): void
    {
        $instagram = SocialPlatform::Instagram;
        $this->assertSame('instagram', $instagram->value);
        $this->assertSame('Instagram', $instagram->label());
        $this->assertSame('fa-brands fa-instagram', $instagram->iconClass());
        $this->assertSame('#E4405F', $instagram->color());

        $x = SocialPlatform::X;
        $this->assertSame('x', $x->value);
        $this->assertSame('X', $x->label());
        $this->assertSame('fa-brands fa-x-twitter', $x->iconClass());

        $discord = SocialPlatform::Discord;
        $this->assertSame('discord', $discord->value);
        $this->assertSame('Discord', $discord->label());
        $this->assertSame('fa-brands fa-discord', $discord->iconClass());

        $youtube = SocialPlatform::Youtube;
        $this->assertSame('youtube', $youtube->value);
        $this->assertSame('YouTube', $youtube->label());
        $this->assertSame('fa-brands fa-youtube', $youtube->iconClass());
    }

    public function testSocialPlatformValidation(): void
    {
        $this->assertTrue(SocialPlatform::isValid('instagram'));
        $this->assertTrue(SocialPlatform::isValid('INSTAGRAM'));
        $this->assertTrue(SocialPlatform::isValid('facebook'));
        $this->assertTrue(SocialPlatform::isValid('discord'));
        $this->assertTrue(SocialPlatform::isValid('threads'));
        $this->assertTrue(SocialPlatform::isValid('x'));
        $this->assertTrue(SocialPlatform::isValid('twitter'));
        $this->assertTrue(SocialPlatform::isValid('github'));

        $this->assertFalse(SocialPlatform::isValid('hacked_platform'));
        $this->assertFalse(SocialPlatform::isValid('<script>alert(1)</script>'));
        $this->assertFalse(SocialPlatform::isValid(''));
    }

    public function testFromSafeSuccessAndFailure(): void
    {
        $platform = SocialPlatform::fromSafe('github');
        $this->assertSame(SocialPlatform::Github, $platform);

        $this->expectException(InvalidArgumentException::class);
        SocialPlatform::fromSafe('manipulated_platform_key');
    }

    public function testSocialPlatformOptions(): void
    {
        $options = SocialPlatform::options();
        $this->assertIsArray($options);
        $this->assertGreaterThanOrEqual(25, count($options));

        $first = $options[0];
        $this->assertArrayHasKey('value', $first);
        $this->assertArrayHasKey('label', $first);
        $this->assertArrayHasKey('icon', $first);
        $this->assertArrayHasKey('color', $first);
    }
}
