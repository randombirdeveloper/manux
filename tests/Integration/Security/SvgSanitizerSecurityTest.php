<?php

declare(strict_types=1);

namespace Tests\Integration\Security;

use App\Security\FileUploadSanitizer;
use App\Security\Sanitizer;
use App\Security\SvgSanitizer;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class SvgSanitizerSecurityTest extends TestCase
{
    public function testCleansScriptTagsFromSvg(): void
    {
        $maliciousSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100"><script>alert("xss")</script><circle cx="50" cy="50" r="40"/></svg>';
        $cleaned = SvgSanitizer::clean($maliciousSvg);

        $this->assertStringNotContainsString('<script', $cleaned);
        $this->assertStringNotContainsString('alert', $cleaned);
        $this->assertStringContainsString('<circle', $cleaned);
    }

    public function testStripsInlineEventHandlersFromSvg(): void
    {
        $maliciousSvg = '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)" onclick="alert(2)"><rect width="100" height="100" onmouseover="alert(3)"/></svg>';
        $cleaned = SvgSanitizer::clean($maliciousSvg);

        $this->assertStringNotContainsString('onload', $cleaned);
        $this->assertStringNotContainsString('onclick', $cleaned);
        $this->assertStringNotContainsString('onmouseover', $cleaned);
        $this->assertStringContainsString('<rect', $cleaned);
    }

    public function testSanitizerHelperSupportsSvgContext(): void
    {
        $input = '<svg><script>evil()</script><path d="M0 0h10v10H0z"/></svg>';
        $output = Sanitizer::clean($input, 'svg');

        $this->assertStringNotContainsString('script', $output);
        $this->assertStringContainsString('path', $output);
    }

    public function testFileUploadSanitizerValidatesAndCleansSvg(): void
    {
        $validSvg = '<?xml version="1.0" encoding="UTF-8"?><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M12 2L2 22h20L12 2z"/></svg>';
        FileUploadSanitizer::inspectBinaryContent($validSvg, 'svg');
        $this->assertTrue(true);

        $invalidSvg = '<svg><script>alert(1)</script></svg>';
        $this->expectException(InvalidArgumentException::class);
        FileUploadSanitizer::inspectBinaryContent($invalidSvg, 'svg');
    }
}
