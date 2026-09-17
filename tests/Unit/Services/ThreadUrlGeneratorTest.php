<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\ThreadUrlGenerator;
use PHPUnit\Framework\TestCase;

final class ThreadUrlGeneratorTest extends TestCase
{
    public function testUrlWithObject(): void
    {
        $thread = (object)[
            'id' => 441,
            'slug' => 'php-kurulum-rehberi-441',
            'title' => 'PHP Kurulum Rehberi',
        ];

        $url = ThreadUrlGenerator::url($thread);
        self::assertStringContainsString('php-kurulum-rehberi-441', $url);
    }

    public function testUrlWithArray(): void
    {
        $thread = [
            'id' => 500,
            'slug' => 'deneme-konusu-500',
            'title' => 'Deneme Konusu',
        ];

        $url = ThreadUrlGenerator::url($thread);
        self::assertStringContainsString('deneme-konusu-500', $url);
    }

    public function testUrlWithMissingSlugGeneratesFromTitle(): void
    {
        $thread = [
            'id' => 123,
            'title' => 'Örnek Başlık',
        ];

        $url = ThreadUrlGenerator::url($thread);
        self::assertStringContainsString('ornek-baslik-123', $url);
    }

    public function testUrlWithLegacySlugWithoutIdSuffixGeneratesFromTitle(): void
    {
        $thread = [
            'id' => 777,
            'slug' => 'eski-slug',
            'title' => 'Eski Başlık',
        ];

        $url = ThreadUrlGenerator::url($thread);
        self::assertStringContainsString('eski-baslik-777', $url);
    }

    public function testUrlWithMismatchedSlugIdRegeneratesFromTitle(): void
    {
        $thread = [
            'id' => 888,
            'slug' => 'eski-baslik-123',
            'title' => 'Eski Başlık',
        ];

        $url = ThreadUrlGenerator::url($thread);
        self::assertStringContainsString('eski-baslik-888', $url);
        self::assertStringNotContainsString('123', $url);
    }

    public function testUrlWithIntegerId(): void
    {
        $url = ThreadUrlGenerator::url(441);
        self::assertStringContainsString('441', $url);
    }

    public function testUrlWithNumericString(): void
    {
        $url = ThreadUrlGenerator::url('999');
        self::assertStringContainsString('999', $url);
    }

    public function testUrlWithQueryParams(): void
    {
        $thread = [
            'id' => 441,
            'slug' => 'rehber-441',
        ];

        $url = ThreadUrlGenerator::url($thread, ['page' => 2, 'sort' => 'desc']);
        self::assertStringContainsString('page=2', $url);
        self::assertStringContainsString('sort=desc', $url);
    }

    public function testUrlWithAnchor(): void
    {
        $thread = [
            'id' => 441,
            'slug' => 'rehber-441',
        ];

        $url = ThreadUrlGenerator::url($thread, [], 'reply-editor');
        self::assertStringEndsWith('#reply-editor', $url);

        $urlWithHash = ThreadUrlGenerator::url($thread, [], '#post-105');
        self::assertStringEndsWith('#post-105', $urlWithHash);
        self::assertStringNotContainsString('##', $urlWithHash);
    }

    public function testUrlWithInvalidIdReturnsHash(): void
    {
        self::assertSame('#', ThreadUrlGenerator::url(0));
        self::assertSame('#', ThreadUrlGenerator::url(-5));
        self::assertSame('#', ThreadUrlGenerator::url(['id' => 0]));
    }
}
