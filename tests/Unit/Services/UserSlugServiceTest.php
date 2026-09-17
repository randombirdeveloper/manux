<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\UserSlugService;
use PHPUnit\Framework\TestCase;

final class UserSlugServiceTest extends TestCase
{
    public function testGenerateTurkishTransliteration(): void
    {
        $slug = UserSlugService::generate('Şükrü_Örnek', 42);
        self::assertSame('sukru_ornek-42', $slug);

        $slug2 = UserSlugService::generate('İlkay Çetin', 7);
        self::assertSame('ilkay-cetin-7', $slug2);
    }

    public function testGeneratePunctuationAndWhitespaceCollapse(): void
    {
        $slug = UserSlugService::generate('   Hello,   World!  ', 25);
        self::assertSame('hello-world-25', $slug);
    }

    public function testGenerateFallbackWhenEmpty(): void
    {
        $slug = UserSlugService::generate('??? !!!', 99);
        self::assertSame('user-99', $slug);

        $slugEmpty = UserSlugService::generate('', 10);
        self::assertSame('user-10', $slugEmpty);
    }

    public function testParseValidUsernameAndId(): void
    {
        [$username, $id] = UserSlugService::parse('ahmet-10');
        self::assertSame('ahmet', $username);
        self::assertSame(10, $id);

        [$username2, $id2] = UserSlugService::parse('john-doe-42');
        self::assertSame('john-doe', $username2);
        self::assertSame(42, $id2);

        [$username3, $id3] = UserSlugService::parse('user_name.test-1');
        self::assertSame('user_name.test', $username3);
        self::assertSame(1, $id3);
    }

    public function testParsePureIdReturnsNullNull(): void
    {
        [$username, $id] = UserSlugService::parse('42');
        self::assertNull($username);
        self::assertNull($id);

        [$username2, $id2] = UserSlugService::parse(42);
        self::assertNull($username2);
        self::assertNull($id2);

        self::assertNull(UserSlugService::extractId('42'));
        self::assertNull(UserSlugService::extractId(42));
    }

    public function testParseInvalidFormats(): void
    {
        self::assertSame([null, null], UserSlugService::parse(''));
        self::assertSame([null, null], UserSlugService::parse('   '));
        self::assertSame([null, null], UserSlugService::parse('just-a-username'));
        self::assertSame([null, null], UserSlugService::parse('-42'));
        self::assertSame([null, null], UserSlugService::parse('username-0'));
        self::assertSame([null, null], UserSlugService::parse('username--5'));
        self::assertSame([null, null], UserSlugService::parse(null));

        self::assertNull(UserSlugService::extractId('just-a-username'));
        self::assertNull(UserSlugService::extractUsername('42'));
    }
}
