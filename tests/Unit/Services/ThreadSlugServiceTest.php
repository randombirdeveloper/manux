<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\ThreadSlugService;
use PHPUnit\Framework\TestCase;

final class ThreadSlugServiceTest extends TestCase
{
    public function testGenerateTurkishTransliteration(): void
    {
        $title = 'PHP Kurulum Rehberi ve Türkçe Çözümler: Işık, Şelale, Örnek';
        $slug = ThreadSlugService::generate($title, 441);

        self::assertSame('php-kurulum-rehberi-ve-turkce-cozumler-isik-selale-ornek-441', $slug);
    }

    public function testGenerateTurkishCapitalIDottedAndDotless(): void
    {
        $title = 'İSTANBUL ve Iğdır';
        $slug = ThreadSlugService::generate($title, 10);

        self::assertSame('istanbul-ve-igdir-10', $slug);
    }

    public function testGeneratePunctuationAndWhitespaceCollapse(): void
    {
        $title = '   Hello,   World!   How--are... you???  ';
        $slug = ThreadSlugService::generate($title, 25);

        self::assertSame('hello-world-how-are-you-25', $slug);
    }

    public function testGenerateFallbackWhenNoValidCharacters(): void
    {
        $title = '??? @@@ !!! %%%';
        $slug = ThreadSlugService::generate($title, 77);

        self::assertSame('topic-77', $slug);

        $emptyTitle = '';
        $slugEmpty = ThreadSlugService::generate($emptyTitle, 88);

        self::assertSame('topic-88', $slugEmpty);
    }

    public function testGenerateMax200CharactersTruncation(): void
    {
        $longTitle = str_repeat('uzun-bir-kelime-zinciri-', 20);
        $slug = ThreadSlugService::generate($longTitle, 999);

        $lastDash = strrpos($slug, '-');
        self::assertNotFalse($lastDash);
        $base = substr($slug, 0, $lastDash);
        self::assertLessThanOrEqual(200, strlen($base));
        self::assertStringEndsWith('-999', $slug);
        self::assertStringNotContainsString('--', $slug);
    }

    public function testExtractId(): void
    {
        self::assertSame(441, ThreadSlugService::extractId('php-kurulum-rehberi-441'));
        self::assertSame(441, ThreadSlugService::extractId('441'));
        self::assertSame(441, ThreadSlugService::extractId('topic-441'));
        self::assertSame(77, ThreadSlugService::extractId('12345-77'));
        self::assertSame(1, ThreadSlugService::extractId('a-1'));

        self::assertNull(ThreadSlugService::extractId(''));
        self::assertNull(ThreadSlugService::extractId('just-a-slug'));
        self::assertNull(ThreadSlugService::extractId('no-numbers-here'));
        self::assertNull(ThreadSlugService::extractId('-123-abc'));
    }

    public function testGenerateFromLocalizedJsonTitle(): void
    {
        $json = json_encode([
            'tr' => 'Anime ve Manga Takibi',
            'en' => 'Anime and Manga Tracking',
        ]);
        $slug = ThreadSlugService::generate($json, 123);
        self::assertStringNotContainsString('json', $slug);
        self::assertStringNotContainsString('quot', $slug);
        self::assertStringEndsWith('-123', $slug);
    }
}
