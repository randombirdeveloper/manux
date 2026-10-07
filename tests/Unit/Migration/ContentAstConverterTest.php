<?php

declare(strict_types=1);

namespace Tests\Unit\Migration;

use App\Modules\Migration\Application\Service\ContentAstConverter;
use App\Modules\Migration\Domain\Contract\MigrationIdMapRepositoryInterface;
use PHPUnit\Framework\TestCase;

final class ContentAstConverterTest extends TestCase
{
    public function testFormattingConversion(): void
    {
        $converter = new ContentAstConverter();
        $input = '[b]Bold text[/b] and [i]italic text[/i] with [url=https://example.com]link[/url]';
        $result = $converter->convert($input);

        $this->assertStringContainsString('**Bold text**', $result['markdown']);
        $this->assertStringContainsString('*italic text*', $result['markdown']);
        $this->assertStringContainsString('[link](https://example.com)', $result['markdown']);
    }

    public function testQuoteAndCodeConversion(): void
    {
        $converter = new ContentAstConverter();
        $input = '[quote="JohnDoe"]Hello world[/quote][code=php]echo "test";[/code]';
        $result = $converter->convert($input);

        $this->assertStringContainsString('> **JohnDoe:**', $result['markdown']);
        $this->assertStringContainsString('> Hello world', $result['markdown']);
        $this->assertStringContainsString('```php', $result['markdown']);
        $this->assertStringContainsString('echo "test";', $result['markdown']);
    }

    public function testAttachmentConversion(): void
    {
        $idMapper = $this->createMock(MigrationIdMapRepositoryInterface::class);
        $idMapper->method('findTargetId')->willReturn('42');

        $converter = new ContentAstConverter($idMapper);
        $input = 'Here is an attachment: [attach]100[/attach]';
        $result = $converter->convert($input, 'run-123');

        $this->assertStringContainsString('![attachment](/api/v1/attachments/42)', $result['markdown']);
    }

    public function testUnknownTagsLogged(): void
    {
        $converter = new ContentAstConverter();
        $input = '[customtag]Some custom content[/customtag]';
        $result = $converter->convert($input);

        $this->assertContains('customtag', $result['unknown_tags']);
        $this->assertSame('Some custom content', $result['markdown']);
    }
}
