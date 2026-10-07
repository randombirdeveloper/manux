<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Container;
use App\I18n\Translator;
use App\Services\TextPresenter;
use App\View\Components\AbstractComponent;
use PHPUnit\Framework\TestCase;

final class TextPresenterTest extends TestCase
{
    protected function setUp(): void
    {
        $container = new Container();
        Container::setInstance($container);
        $translator = new Translator('en', __DIR__ . '/../../lang');
        $container->singleton(Translator::class, fn () => $translator);
    }

    public function testNormalizeTitleAvoidsDoubleEncoding(): void
    {
        $input = 'Tom &amp; Jerry';
        $normalized = TextPresenter::normalizeTitle($input);
        self::assertSame('Tom &amp; Jerry', $normalized);

        $plain = 'Tom & Jerry';
        self::assertSame('Tom &amp; Jerry', TextPresenter::normalizeTitle($plain));

        $complex = 'Q&amp;A &gt; Help &lt;Section&gt;';
        self::assertSame('Q&amp;A &gt; Help &lt;Section&gt;', TextPresenter::normalizeTitle($complex));
    }

    public function testNormalizeTitleEscapesMaliciousInput(): void
    {
        $xss = '<script>alert("xss")</script>';
        $escaped = TextPresenter::normalizeTitle($xss);
        self::assertStringNotContainsString('<script>', $escaped);
        self::assertStringContainsString('&lt;script&gt;', $escaped);
    }

    public function testSafeTextBehavesConsistentlyWithEntities(): void
    {
        $text = 'Quotes &quot;Hello&quot; &amp; &#039;World&#039;';
        $safe = TextPresenter::safeText($text);
        self::assertSame('Quotes &quot;Hello&quot; &amp; &#039;World&#039;', $safe);
    }

    public function testFormatMetricCount(): void
    {
        self::assertSame('0', TextPresenter::formatMetricCount(0));
        self::assertSame('42', TextPresenter::formatMetricCount(42));
        self::assertSame('1,250', TextPresenter::formatMetricCount(1250));
        self::assertSame('1,000,000', TextPresenter::formatMetricCount(1000000));
    }

    public function testPluralizeWithTransChoice(): void
    {
        $zero = TextPresenter::pluralize('messages.posts_count', 0);
        self::assertSame('No posts', $zero);

        $one = TextPresenter::pluralize('messages.posts_count', 1);
        self::assertSame('1 post', $one);

        $many = TextPresenter::pluralize('messages.posts_count', 5);
        self::assertSame('5 posts', $many);
    }

    public function testAbstractComponentSanitizeUsesTextPresenter(): void
    {
        $dummy = new class () extends AbstractComponent {
            public function getName(): string
            {
                return 'dummy';
            }

            public function getCategory(): string
            {
                return 'general';
            }

            public function getIcon(): string
            {
                return 'box';
            }

            public function getDefaultProps(): array
            {
                return [];
            }

            public function getEditableProps(): array
            {
                return [];
            }

            public function testSanitize(string $v): string
            {
                return $this->sanitize($v);
            }

            public function render(array $props = [], array $slots = []): string
            {
                return '';
            }
        };

        self::assertSame('Bread &amp; Butter', $dummy->testSanitize('Bread &amp; Butter'));
        self::assertSame('Bread &amp; Butter', $dummy->testSanitize('Bread & Butter'));
    }
}
