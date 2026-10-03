<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Plugins\DataSaverPlugin\Domain\LetterAvatarGenerator;
use PHPUnit\Framework\TestCase;

final class LetterAvatarGeneratorTest extends TestCase
{
    private LetterAvatarGenerator $generator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->generator = new LetterAvatarGenerator();
    }

    public function testExtractInitialsWithTurkishCharacters(): void
    {
        self::assertSame('İÇ', $this->generator->extractInitials('ismail çetin'));
        self::assertSame('ŞÖ', $this->generator->extractInitials('şükrü öztürk'));
        self::assertSame('ĞÜ', $this->generator->extractInitials('ğani ünal'));
        self::assertSame('IŞ', $this->generator->extractInitials('ışık'));
        self::assertSame('İL', $this->generator->extractInitials('ilker'));
        self::assertSame('ÇE', $this->generator->extractInitials('çetin'));
        self::assertSame('ŞU', $this->generator->extractInitials('şule'));
    }

    public function testExtractInitialsSingleAndMultiWord(): void
    {
        self::assertSame('AL', $this->generator->extractInitials('Alice'));
        self::assertSame('AB', $this->generator->extractInitials('Alice Bob'));
        self::assertSame('AC', $this->generator->extractInitials('Alice Bob Charlie'));
        self::assertSame('U', $this->generator->extractInitials(''));
        self::assertSame('U', $this->generator->extractInitials('   '));
    }

    public function testGetColorForNameDeterministic(): void
    {
        $color1 = $this->generator->getColorForName('Alice');
        $color2 = $this->generator->getColorForName('Alice');
        self::assertSame($color1, $color2);
        self::assertMatchesRegularExpression('/^#[0-9A-Fa-f]{6}$/', $color1);

        $emptyColor = $this->generator->getColorForName('');
        self::assertMatchesRegularExpression('/^#[0-9A-Fa-f]{6}$/', $emptyColor);
    }

    public function testGenerateSvg(): void
    {
        $svg = $this->generator->generateSvg('Ahmet Yılmaz', 64);

        self::assertStringContainsString('<svg', $svg);
        self::assertStringContainsString('width="64"', $svg);
        self::assertStringContainsString('height="64"', $svg);
        self::assertStringContainsString('viewBox="0 0 64 64"', $svg);
        self::assertStringContainsString('AY', $svg);
        self::assertStringContainsString('</svg>', $svg);
    }

    public function testGenerateHtml(): void
    {
        $html = $this->generator->generateHtml('Mehmet Öz', 40, 'custom-avatar-class');

        self::assertStringContainsString('letter-avatar-badge', $html);
        self::assertStringContainsString('custom-avatar-class', $html);
        self::assertStringContainsString('width:40px', $html);
        self::assertStringContainsString('height:40px', $html);
        self::assertStringContainsString('MÖ', $html);
        self::assertStringContainsString('border-radius:10px', $html);
    }
}
