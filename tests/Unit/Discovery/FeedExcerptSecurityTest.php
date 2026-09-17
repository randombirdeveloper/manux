<?php

declare(strict_types=1);

namespace Tests\Unit\Discovery;

use App\Modules\Discovery\Application\Service\FeedExcerptService;
use PHPUnit\Framework\TestCase;

class FeedExcerptSecurityTest extends TestCase
{
    private FeedExcerptService $service;

    protected function setUp(): void
    {
        $this->service = new FeedExcerptService();
    }

    public function testStripsScriptAndStyleTagsCompletely(): void
    {
        $raw = '<p>Normal text</p><script>alert("xss")</script><style>body{color:red}</style><iframe>src="bad"</iframe> Extra text.';
        $excerpt = $this->service->generateExcerpt($raw, 320);

        self::assertStringNotContainsString('script', $excerpt);
        self::assertStringNotContainsString('alert', $excerpt);
        self::assertStringNotContainsString('style', $excerpt);
        self::assertStringNotContainsString('iframe', $excerpt);
        self::assertStringContainsString('Normal text Extra text.', $excerpt);
    }

    public function testStripsSpoilerAndHiddenContentCompletely(): void
    {
        $raw = 'Herkese açık kısım. [spoiler]Gizli sürpriz son[/spoiler] [hide]VIP şifre 1234[/hide] [secret]Gizli mesaj[/secret] Devam metni.';
        $excerpt = $this->service->generateExcerpt($raw, 320);

        self::assertStringContainsString('Herkese açık kısım.', $excerpt);
        self::assertStringContainsString('Devam metni.', $excerpt);
        self::assertStringNotContainsString('Gizli sürpriz son', $excerpt);
        self::assertStringNotContainsString('VIP şifre 1234', $excerpt);
        self::assertStringNotContainsString('Gizli mesaj', $excerpt);
    }

    public function testStripsQuotesAndBlockquotes(): void
    {
        $raw = 'Kendi düşüncem. [quote="yazar"]Alıntılanan uzun yazı[/quote] <blockquote>HTML alıntı</blockquote> Kendi sonucum.';
        $excerpt = $this->service->generateExcerpt($raw, 320);

        self::assertStringContainsString('Kendi düşüncem.', $excerpt);
        self::assertStringContainsString('Kendi sonucum.', $excerpt);
        self::assertStringNotContainsString('Alıntılanan uzun yazı', $excerpt);
        self::assertStringNotContainsString('HTML alıntı', $excerpt);
    }

    public function testStripsCodeAndMediaTags(): void
    {
        $raw = 'Açıklama: [code]const x = 10;[/code] [img]https://test.com/a.jpg[/img] [video]https://youtube.com/v[/video] [attach]12[/attach] Sonuç.';
        $excerpt = $this->service->generateExcerpt($raw, 320);

        self::assertStringContainsString('Açıklama:', $excerpt);
        self::assertStringContainsString('Sonuç.', $excerpt);
        self::assertStringNotContainsString('const x', $excerpt);
        self::assertStringNotContainsString('https://test.com', $excerpt);
        self::assertStringNotContainsString('[attach', $excerpt);
    }

    public function testUnicodeWordBoundaryTruncationTurkishAndGerman(): void
    {
        $longText = 'Türkçe karakterler: çığırtkan, şemsiye, öğle, üniversite, ılık. '
            . 'Deutsche Sonderzeichen: Übergröße, Schloß, Äpfel, Füße. '
            . str_repeat('Bu çok uzun bir metin parçasıdır ve güvenli kelime sınırında kesilmelidir. ', 10);

        $excerpt = $this->service->generateExcerpt($longText, 200);

        self::assertLessThanOrEqual(203, mb_strlen($excerpt, 'UTF-8'));
        self::assertStringEndsWith('...', $excerpt);
        self::assertStringContainsString('çığırtkan', $excerpt);
        self::assertStringContainsString('Übergröße', $excerpt);
    }

    public function testLengthClamping(): void
    {
        $text = str_repeat('Deneme kelimesi ve test içeriği. ', 50);

        
        $short = $this->service->generateExcerpt($text, 50);
        self::assertLessThanOrEqual(165, mb_strlen($short, 'UTF-8'));

        
        $long = $this->service->generateExcerpt($text, 2000);
        self::assertLessThanOrEqual(805, mb_strlen($long, 'UTF-8'));
    }
}
