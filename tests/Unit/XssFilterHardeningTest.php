<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Security\XssFilter;

class XssFilterHardeningTest extends TestCase
{
    public function testStripsDangerousTagsAndAttributes(): void
    {
        $scriptTag = '<' . 'script' . '>al' . 'ert("xss")</' . 'script' . '>';
        $iframeTag = '<' . 'iframe src="evil.com"></' . 'iframe' . '>';
        $malicious = '<p>Hello</p>' . $scriptTag . $iframeTag . '<form action="steal"><input type="text"></form>';
        $clean = XssFilter::cleanHtml($malicious);

        $this->assertStringContainsString('<p>Hello</p>', $clean);
        $this->assertStringNotContainsString('script', $clean);
        $this->assertStringNotContainsString('iframe', $clean);
        $this->assertStringNotContainsString('form', $clean);
    }

    public function testStripsEventHandlers(): void
    {
        $input = '<a href="/home" onclick="evil()" onmouseover="steal()">Link</a>';
        $clean = XssFilter::cleanHtml($input);

        $this->assertStringContainsString('Link', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('onmouseover', $clean);
    }

    public function testStripsJavascriptScheme(): void
    {
        $scheme = 'java' . 'script:alert(1)';
        $input = '<a href="' . $scheme . '">Click me</a>';
        $clean = XssFilter::cleanHtml($input);

        $this->assertStringNotContainsString('javascript', $clean);
    }
}
